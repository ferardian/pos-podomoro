<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Debt;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\SalesOrder;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PosController extends Controller
{
    public function index()
    {
        $products = Product::with(['category', 'brand', 'units.tierPrices.priceTier'])->get();
        $customers = Customer::orderBy('name', 'asc')->get();
        $pendingOrdersCount = SalesOrder::where('status', 'pending')->count();
        $confirmedOrdersCount = SalesOrder::where('status', 'confirmed')->count();

        $recentTransactions = Transaction::with(['customer', 'cashier', 'items.product', 'items.unit'])
            ->latest()
            ->take(30)
            ->get();

        return Inertia::render('Pos/Index', [
            'products' => $products,
            'customers' => $customers,
            'recentTransactions' => $recentTransactions,
            'pendingOrdersCount' => $pendingOrdersCount,
            'confirmedOrdersCount' => $confirmedOrdersCount,
            'user' => Auth::user(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.product_unit_id' => 'required|exists:product_units,id',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.subtotal' => 'required|numeric|min:0',
            'total_gross' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'total_net' => 'required|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
            'payment_method' => 'required|in:cash,transfer,qris,tempo',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'sales_order_id' => 'nullable|exists:sales_orders,id',
        ]);

        return DB::transaction(function () use ($validated) {
            $user = Auth::user();
            $invoiceNumber = 'INV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
            $isTempo = ($validated['payment_method'] === 'tempo' || $validated['paid_amount'] < $validated['total_net']);
            $changeAmount = max(0, $validated['paid_amount'] - $validated['total_net']);

            $transaction = Transaction::create([
                'invoice_number' => $invoiceNumber,
                'sales_order_id' => $validated['sales_order_id'] ?? null,
                'cashier_id' => $user->id,
                'customer_id' => $validated['customer_id'] ?? null,
                'total_gross' => $validated['total_gross'],
                'discount' => $validated['discount'] ?? 0,
                'total_net' => $validated['total_net'],
                'paid_amount' => $validated['paid_amount'],
                'change_amount' => $changeAmount,
                'payment_method' => $validated['payment_method'],
                'payment_status' => $isTempo ? 'tempo' : 'lunas',
                'due_date' => $isTempo ? ($validated['due_date'] ?? now()->addDays(14)->toDateString()) : null,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $unit = ProductUnit::findOrFail($item['product_unit_id']);
                $product = Product::findOrFail($item['product_id']);

                // Calculate base quantity to deduct from physical stock
                $baseQty = $item['qty'] * $unit->conversion_ratio;

                // Create transaction item record
                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $product->id,
                    'product_unit_id' => $unit->id,
                    'qty' => $item['qty'],
                    'conversion_ratio' => $unit->conversion_ratio,
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['subtotal'],
                    'cost_price' => $unit->cost_price,
                ]);

                // Deduct physical stock
                $product->stock_physical = max(0, $product->stock_physical - $baseQty);

                // If converted from an approved sales order, also release booked stock
                if (!empty($validated['sales_order_id'])) {
                    $product->stock_booked = max(0, $product->stock_booked - $baseQty);
                }

                $product->save();
            }

            // If tempo payment, create Debt record and update customer balance
            if ($isTempo && !empty($validated['customer_id'])) {
                $remainingDebt = max(0, $validated['total_net'] - $validated['paid_amount']);
                Debt::create([
                    'customer_id' => $validated['customer_id'],
                    'transaction_id' => $transaction->id,
                    'total_debt' => $remainingDebt,
                    'remaining_debt' => $remainingDebt,
                    'due_date' => $validated['due_date'] ?? now()->addDays(14)->toDateString(),
                    'status' => 'unpaid',
                ]);

                $customer = Customer::find($validated['customer_id']);
                if ($customer) {
                    $customer->increment('current_debt', $remainingDebt);
                }
            }

            // If linked to Sales Order, mark SO as completed
            if (!empty($validated['sales_order_id'])) {
                SalesOrder::where('id', $validated['sales_order_id'])->update(['status' => 'completed']);
            }

            // Record cash/transfer payment in Cashbox
            $effectiveCashReceived = $isTempo ? (float)($validated['paid_amount'] ?? 0) : (float)$validated['total_net'];
            if ($effectiveCashReceived > 0) {
                $defaultCashbox = \App\Models\Cashbox::where('is_default', true)->first() ?? \App\Models\Cashbox::first();
                if ($defaultCashbox) {
                    $defaultCashbox->increment('balance', $effectiveCashReceived);
                    \App\Models\CashTransaction::create([
                        'cashbox_id' => $defaultCashbox->id,
                        'user_id' => $user->id,
                        'type' => 'in',
                        'category' => 'Penjualan Kasir POS',
                        'amount' => $effectiveCashReceived,
                        'transaction_date' => now()->toDateString(),
                        'reference_type' => 'transaction',
                        'reference_id' => $transaction->id,
                        'description' => "Penjualan Faktur {$invoiceNumber} (" . strtoupper($validated['payment_method']) . ")",
                    ]);
                }
            }

            return redirect()->back()->with('success_transaction', [
                'id' => $transaction->id,
                'invoice_number' => $transaction->invoice_number,
                'total_net' => $transaction->total_net,
                'paid_amount' => $transaction->paid_amount,
                'change_amount' => $transaction->change_amount,
                'payment_method' => $transaction->payment_method,
                'payment_status' => $transaction->payment_status,
                'created_at' => $transaction->created_at->format('d/m/Y H:i'),
            ]);
        });
    }
}
