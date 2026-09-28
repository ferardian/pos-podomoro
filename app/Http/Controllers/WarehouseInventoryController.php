<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductLocation;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class WarehouseInventoryController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with(['category', 'brand', 'units'])
            ->latest()
            ->get();

        // Strip ALL price information so warehouse staff cannot see financial figures
        $products->each(function ($product) {
            $product->units->each(function ($unit) {
                $unit->cost_price = null;
                $unit->price_retail = null;
                $unit->price_technician = null;
                $unit->price_contractor = null;
                $unit->price_wholesale = null;
            });
        });

        $categories = Category::orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        // Summary counts for warehouse dashboard cards
        $totalSku = $products->count();
        $totalPhysicalStock = (float) $products->sum('stock_physical');
        $totalBookedStock = (float) $products->sum('stock_booked');
        $totalAvailableStock = (float) $products->sum('stock_available');
        $lowStockCount = $products->filter(fn ($p) => $p->stock_available <= $p->min_stock && $p->stock_available > 0)->count();
        $outOfStockCount = $products->filter(fn ($p) => $p->stock_available <= 0)->count();

        // Recent stock adjustments history
        $recentAdjustments = StockAdjustment::with(['product', 'user'])
            ->latest()
            ->take(30)
            ->get();

        return Inertia::render('Warehouse/Inventory', [
            'products'          => $products,
            'categories'        => $categories,
            'brands'            => $brands,
            'locations'         => $locations,
            'stats'             => [
                'total_sku'             => $totalSku,
                'total_physical_stock'  => $totalPhysicalStock,
                'total_booked_stock'    => $totalBookedStock,
                'total_available_stock' => $totalAvailableStock,
                'low_stock_count'       => $lowStockCount,
                'out_of_stock_count'    => $outOfStockCount,
            ],
            'recentAdjustments' => $recentAdjustments,
            'user'              => Auth::user(),
        ]);
    }

    public function adjustStock(Request $request, $id)
    {
        $validated = $request->validate([
            'type'        => 'required|in:in,out,adjustment',
            'qty'         => 'required|numeric|min:0',
            'reason'      => 'required|string',
            'location_id' => 'nullable|exists:locations,id',
        ]);

        return DB::transaction(function () use ($id, $validated) {
            $product = Product::findOrFail($id);
            $user = Auth::user();
            $qtyChange = (float)$validated['qty'];
            $oldStock = (float)$product->stock_physical;

            $defaultLoc = Location::where('is_default', true)->first() ?? Location::first();
            $locId = $validated['location_id'] ?? ($defaultLoc ? $defaultLoc->id : 1);
            $prodLoc = ProductLocation::firstOrCreate(
                ['product_id' => $product->id, 'location_id' => $locId],
                ['stock_physical' => 0, 'min_stock' => 0]
            );

            if ($validated['type'] === 'adjustment') {
                // Set to exact physical count
                $diff = $qtyChange - $oldStock;
                $product->stock_physical = $qtyChange;
                $prodLoc->stock_physical = max(0, (float)$prodLoc->stock_physical + $diff);
                $finalChange = $diff;
            } elseif ($validated['type'] === 'in') {
                $product->stock_physical += $qtyChange;
                $prodLoc->stock_physical += $qtyChange;
                $finalChange = $qtyChange;
            } else { // out
                $product->stock_physical = max(0, $product->stock_physical - $qtyChange);
                $prodLoc->stock_physical = max(0, $prodLoc->stock_physical - $qtyChange);
                $finalChange = -$qtyChange;
            }

            $product->save();
            $prodLoc->save();

            $loc = Location::find($locId);
            $locName = $loc ? $loc->name : 'Gudang Utama';

            StockAdjustment::create([
                'product_id'  => $product->id,
                'user_id'     => $user->id,
                'type'        => $validated['type'],
                'qty_change'  => $finalChange,
                'reason'      => $validated['reason'] . " [Lokasi: {$locName}, Oleh: {$user->name}]",
            ]);

            return back()->with('success', "Stok fisik {$product->name} berhasil disesuaikan menjadi {$product->stock_physical}.");
        });
    }

    public function exportExcel()
    {
        $products = Product::with(['category', 'brand', 'units'])->orderBy('name')->get();
        $fileName = 'Lembar_Stok_Opname_Gudang_' . date('Ymd_His') . '.xls';

        $headers = [
            "Content-Type"        => "application/vnd.ms-excel; charset=utf-8",
            "Content-Disposition" => "attachment; filename=\"{$fileName}\"",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function () use ($products) {
            $output = fopen('php://output', 'w');

            $html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
            $html .= '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
            $html .= '<style>';
            $html .= 'body { font-family: "Calibri", "Segoe UI", Arial, sans-serif; font-size: 10pt; }';
            $html .= '.title { font-size: 14pt; font-weight: bold; color: #0f172a; }';
            $html .= 'table { border-collapse: collapse; width: 100%; }';
            $html .= 'th { background-color: #1e293b; color: #ffffff; border: 1px solid #000; padding: 6px; font-size: 9pt; }';
            $html .= 'td { border: 1px solid #cbd5e1; padding: 5px; font-size: 9pt; }';
            $html .= '.center { text-align: center; }';
            $html .= '.right { text-align: right; }';
            $html .= '.bold { font-weight: bold; }';
            $html .= '</style></head><body>';

            $html .= '<div class="title">LEMBAR AUDIT STOK OPNAME FISIK GUDANG</div>';
            $html .= '<p>Tanggal Cetak: ' . date('d/m/Y H:i') . ' | Petugas Gudang: ' . (Auth::user()->name ?? 'Gudang') . '</p>';
            $html .= '<table>';
            $html .= '<thead><tr>';
            $html .= '<th style="width:35px;">No</th>';
            $html .= '<th style="width:100px;">Kode SKU</th>';
            $html .= '<th style="width:120px;">Barcode</th>';
            $html .= '<th style="width:280px;">Nama Barang</th>';
            $html .= '<th style="width:120px;">Kategori</th>';
            $html .= '<th style="width:100px;">Merk</th>';
            $html .= '<th style="width:70px;">Satuan</th>';
            $html .= '<th style="width:80px;">Stok Sistem</th>';
            $html .= '<th style="width:80px;">Booked SO</th>';
            $html .= '<th style="width:85px;">Sedia Sistem</th>';
            $html .= '<th style="width:90px; background-color:#e2e8f0; color:#0f172a;">Hitung Fisik</th>';
            $html .= '<th style="width:80px; background-color:#e2e8f0; color:#0f172a;">Selisih</th>';
            $html .= '<th style="width:140px; background-color:#e2e8f0; color:#0f172a;">Keterangan / Paraf</th>';
            $html .= '</tr></thead><tbody>';

            $no = 1;
            foreach ($products as $p) {
                $baseUnit = $p->units->firstWhere('is_base_unit', true) ?? $p->units->first();
                $html .= '<tr>';
                $html .= '<td class="center">' . $no++ . '</td>';
                $html .= '<td>' . htmlspecialchars($p->sku) . '</td>';
                $html .= '<td>' . htmlspecialchars($p->barcode ?? '-') . '</td>';
                $html .= '<td class="bold">' . htmlspecialchars($p->name) . '</td>';
                $html .= '<td>' . htmlspecialchars($p->category->name ?? '-') . '</td>';
                $html .= '<td>' . htmlspecialchars($p->brand->name ?? '-') . '</td>';
                $html .= '<td class="center">' . htmlspecialchars($baseUnit->unit_name ?? 'Pcs') . '</td>';
                $html .= '<td class="center bold">' . $p->stock_physical . '</td>';
                $html .= '<td class="center">' . $p->stock_booked . '</td>';
                $html .= '<td class="center bold">' . $p->stock_available . '</td>';
                $html .= '<td style="background-color:#f8fafc;"></td>'; // Kosong untuk diisi tulisan tangan orang gudang
                $html .= '<td style="background-color:#f8fafc;"></td>';
                $html .= '<td style="background-color:#f8fafc;"></td>';
                $html .= '</tr>';
            }

            $html .= '</tbody></table></body></html>';

            fwrite($output, $html);
            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }
}
