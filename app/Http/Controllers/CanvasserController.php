<?php

namespace App\Http\Controllers;

use App\Models\Cashbox;
use App\Models\CashTransaction;
use App\Models\Customer;
use App\Models\Debt;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductLocation;
use App\Models\ProductUnit;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SalesTarget;
use App\Models\Setting;
use App\Models\StockAdjustment;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CanvasserController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        if ($user->role === 'sales_canvasser') {
            $activeLocation = Location::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'name' => 'Kanvas - ' . $user->name,
                    'code' => 'KNV-' . str_pad((string) $user->id, 3, '0', STR_PAD_LEFT),
                    'type' => 'canvasser',
                    'address' => 'Mobil Kanvas ' . $user->name,
                    'is_default' => false,
                ]
            );
            $canvasserLocations = [$activeLocation];
        } else {
            $canvasserLocations = Location::with('user:id,name')
                ->where('type', 'canvasser')
                ->orderBy('name')
                ->get();

            $requestedLocationId = $request->query('location_id');
            $activeLocation = $requestedLocationId
                ? $canvasserLocations->firstWhere('id', (int) $requestedLocationId)
                : $canvasserLocations->first();
        }

        $locationStocks = $activeLocation
            ? ProductLocation::where('location_id', $activeLocation->id)
                ->pluck('stock_physical', 'product_id')
            : collect();

        $products = Product::with(['category', 'brand', 'units.tierPrices.priceTier'])
            ->orderBy('name', 'asc')
            ->get()
            ->map(function ($product) use ($locationStocks) {
                $product->canvasser_stock = (float) ($locationStocks[$product->id] ?? 0);
                return $product;
            });

        $customers = Customer::attachOrderActivity(Customer::with('sales:id,name,role')->orderBy('name')->get());
        $followUpSummary = Customer::getFollowUpSummary(15);

        $salesQuery = SalesOrder::with(['customer', 'items.product', 'items.unit', 'transaction', 'sales:id,name', 'location:id,name'])
            ->where('order_source', 'canvasser')
            ->orderBy('created_at', 'desc');

        if ($user->role !== 'admin') {
            $salesQuery->where('sales_id', $user->id);
        } elseif ($activeLocation) {
            $salesQuery->where('location_id', $activeLocation->id);
        }

        $recentSales = $salesQuery->limit(50)->get();

        $todaySalesQuery = SalesOrder::where('order_source', 'canvasser')
            ->whereDate('order_date', now()->toDateString());

        if ($user->role !== 'admin') {
            $todaySalesQuery->where('sales_id', $user->id);
        } elseif ($activeLocation) {
            $todaySalesQuery->where('location_id', $activeLocation->id);
        }

        $todayOrders = $todaySalesQuery->get();

        $todaySummary = [
            'transaction_count' => $todayOrders->count(),
            'total_omset' => (float) $todayOrders->sum('total_amount'),
            'total_cash' => (float) $todayOrders->where('payment_type', 'cash')->sum('paid_amount'),
            'total_transfer' => (float) $todayOrders->where('payment_type', 'transfer')->sum('paid_amount'),
            'total_tempo' => (float) $todayOrders->sum(fn ($o) => max(0, (float) $o->total_amount - (float) $o->paid_amount)),
        ];

        $progressList = SalesTarget::buildProgressForPeriod(now()->format('Y-m'), $user->id);
        $myTarget = $progressList[0] ?? null;

        return Inertia::render('Canvasser/Index', [
            'activeLocation' => $activeLocation,
            'canvasserLocations' => $canvasserLocations,
            'products' => $products,
            'customers' => $customers,
            'followUpSummary' => $followUpSummary,
            'recentSales' => $recentSales,
            'todaySummary' => $todaySummary,
            'myTarget' => $myTarget,
            'user' => $user,
            'settings' => Setting::getSettings(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'location_id' => 'required|exists:locations,id',
            'payment_type' => 'required|in:cash,transfer,tempo',
            'paid_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.product_unit_id' => 'required|exists:product_units,id',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.subtotal' => 'required|numeric|min:0',
        ]);

        $user = Auth::user();
        $location = Location::findOrFail($validated['location_id']);

        if ($location->type !== 'canvasser') {
            throw ValidationException::withMessages([
                'location_id' => 'Lokasi yang dipilih bukan lokasi mobil/kanvas.',
            ]);
        }

        if ($user->role !== 'admin' && (int) $location->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak berhak menjual dari lokasi kanvas milik sales lain.');
        }

        $createdOrder = DB::transaction(function () use ($validated, $user, $location) {
            // 1. Validasi ketersediaan stok di lokasi kanvas
            $preparedItems = [];
            foreach ($validated['items'] as $itemData) {
                $product = Product::findOrFail($itemData['product_id']);
                $unit = ProductUnit::findOrFail($itemData['product_unit_id']);
                $qty = (float) $itemData['qty'];
                $baseQty = $qty * (float) $unit->conversion_ratio;

                $prodLoc = ProductLocation::where('product_id', $product->id)
                    ->where('location_id', $location->id)
                    ->lockForUpdate()
                    ->first();

                $available = (float) ($prodLoc->stock_physical ?? 0);
                if ($available < $baseQty) {
                    throw ValidationException::withMessages([
                        'items' => "Stok di mobil kanvas tidak mencukupi untuk {$product->name} (tersedia: {$available}, dibutuhkan: {$baseQty}).",
                    ]);
                }

                $preparedItems[] = [
                    'product' => $product,
                    'unit' => $unit,
                    'prodLoc' => $prodLoc,
                    'qty' => $qty,
                    'baseQty' => $baseQty,
                    'unit_price' => (float) $itemData['unit_price'],
                    'subtotal' => (float) $itemData['subtotal'],
                ];
            }

            $totalAmount = array_sum(array_column($preparedItems, 'subtotal'));
            $paymentType = $validated['payment_type'];
            $paidAmount = $paymentType === 'tempo'
                ? (float) ($validated['paid_amount'] ?? 0)
                : $totalAmount;

            $paidAmount = min($totalAmount, max(0, $paidAmount));
            $remainingDebt = max(0, $totalAmount - $paidAmount);

            $soNumber = 'CNV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
            $invoiceNumber = 'INV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));

            // 2. Buat SalesOrder dengan order_source = 'canvasser' & status langsung 'completed'
            $order = SalesOrder::create([
                'so_number' => $soNumber,
                'sales_id' => $user->id,
                'order_source' => 'canvasser',
                'location_id' => $location->id,
                'customer_id' => $validated['customer_id'],
                'order_date' => now()->toDateString(),
                'delivery_date' => now()->toDateString(),
                'total_amount' => $totalAmount,
                'payment_type' => $paymentType,
                'status' => 'completed',
                'notes' => $validated['notes'] ?? null,
                'delivered_at' => now(),
                'delivered_by' => $user->id,
                'payment_confirmed_at' => now(),
                'payment_confirmed_by' => $user->id,
                'paid_amount' => $paidAmount,
            ]);

            // 3. Buat Transaction & TransactionItem resmi (agar masuk omset & cetak invoice)
            $transaction = Transaction::create([
                'invoice_number' => $invoiceNumber,
                'sales_order_id' => $order->id,
                'cashier_id' => $user->id,
                'customer_id' => $validated['customer_id'],
                'total_gross' => $totalAmount,
                'discount' => 0,
                'total_net' => $totalAmount,
                'paid_amount' => $paidAmount,
                'change_amount' => 0,
                'payment_method' => $paymentType,
                'payment_status' => $remainingDebt <= 0 ? 'lunas' : ($paidAmount > 0 ? 'dp' : 'tempo'),
                'due_date' => $remainingDebt > 0 ? now()->addDays(14)->toDateString() : null,
                'notes' => trim("Penjualan Canvasser {$soNumber} ({$location->name})" . (!empty($validated['notes']) ? " - {$validated['notes']}" : '')),
            ]);

            foreach ($preparedItems as $row) {
                SalesOrderItem::create([
                    'sales_order_id' => $order->id,
                    'product_id' => $row['product']->id,
                    'product_unit_id' => $row['unit']->id,
                    'qty' => $row['qty'],
                    'unit_price' => $row['unit_price'],
                    'subtotal' => $row['subtotal'],
                    'status' => 'ready',
                ]);

                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $row['product']->id,
                    'product_unit_id' => $row['unit']->id,
                    'qty' => $row['qty'],
                    'conversion_ratio' => $row['unit']->conversion_ratio,
                    'unit_price' => $row['unit_price'],
                    'subtotal' => $row['subtotal'],
                    'cost_price' => $row['unit']->cost_price ?? 0,
                ]);

                // Potong stok fisik di lokasi kanvas & stok fisik global produk
                $row['prodLoc']->decrement('stock_physical', $row['baseQty']);
                $row['product']->decrement('stock_physical', min((float) $row['product']->stock_physical, $row['baseQty']));

                StockAdjustment::create([
                    'product_id' => $row['product']->id,
                    'user_id' => $user->id,
                    'type' => 'out',
                    'qty_change' => -$row['baseQty'],
                    'reason' => "Penjualan Canvasser {$invoiceNumber} ({$location->name})",
                ]);
            }

            // 4. Catat piutang jika tempo / kurang bayar
            if ($remainingDebt > 0) {
                Debt::create([
                    'customer_id' => $validated['customer_id'],
                    'transaction_id' => $transaction->id,
                    'total_debt' => $remainingDebt,
                    'remaining_debt' => $remainingDebt,
                    'due_date' => now()->addDays(14)->toDateString(),
                    'status' => 'unpaid',
                ]);

                $customer = Customer::find($validated['customer_id']);
                if ($customer) {
                    $customer->increment('current_debt', $remainingDebt);
                }
            }

            // 5. Catat kas masuk jika ada pembayaran
            if ($paidAmount > 0) {
                $defaultCashbox = Cashbox::where('is_default', true)->first() ?? Cashbox::first();
                if ($defaultCashbox) {
                    $defaultCashbox->increment('balance', $paidAmount);
                    CashTransaction::create([
                        'cashbox_id' => $defaultCashbox->id,
                        'user_id' => $user->id,
                        'type' => 'in',
                        'category' => 'Penjualan Sales Canvasser',
                        'amount' => $paidAmount,
                        'transaction_date' => now()->toDateString(),
                        'reference_type' => 'transaction',
                        'reference_id' => $transaction->id,
                        'description' => "Penjualan Canvasser {$invoiceNumber} ({$location->name}, " . strtoupper($paymentType) . ")",
                    ]);
                }
            }

            return $order->load(['customer', 'items.product', 'items.unit', 'transaction', 'sales:id,name', 'location:id,name']);
        });

        return back()
            ->with('success', "Penjualan Canvasser {$createdOrder->transaction?->invoice_number} berhasil disimpan!")
            ->with('canvasser_invoice', $createdOrder);
    }
}
