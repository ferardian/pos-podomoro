<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class SalesTarget extends Model
{
    protected $fillable = [
        'sales_id',
        'period_month',
        'target_revenue',
        'target_qty',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'target_revenue' => 'decimal:2',
        'target_qty' => 'decimal:2',
    ];

    public function sales()
    {
        return $this->belongsTo(User::class, 'sales_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items()
    {
        return $this->hasMany(SalesTargetItem::class);
    }

    /**
     * Hitung progres target vs realisasi (SO berstatus completed) untuk periode YYYY-MM,
     * termasuk rincian target spesifik per item produk & estimasi insentif.
     */
    public static function buildProgressForPeriod(string $periodMonth, ?int $onlySalesId = null): array
    {
        $start = Carbon::createFromFormat('Y-m', $periodMonth)->startOfMonth()->toDateString();
        $end = Carbon::createFromFormat('Y-m', $periodMonth)->endOfMonth()->toDateString();

        $salesQuery = User::where('role', 'sales')->orderBy('name');
        if ($onlySalesId !== null) {
            $salesQuery->where('id', $onlySalesId);
        }
        $salesUsers = $salesQuery->get();

        $targetsBySales = static::with(['items.product', 'items.unit'])
            ->where('period_month', $periodMonth)
            ->when($onlySalesId !== null, fn ($q) => $q->where('sales_id', $onlySalesId))
            ->get()
            ->keyBy('sales_id');

        // Realisasi Omset & jumlah SO selesai (hanya status = 'completed')
        $orderStats = SalesOrder::select(
                'sales_id',
                DB::raw("SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END) as actual_revenue"),
                DB::raw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders"),
                DB::raw("SUM(CASE WHEN status IN ('pending', 'confirmed', 'processing', 'packed', 'delivered') THEN 1 ELSE 0 END) as pending_orders")
            )
            ->whereBetween('order_date', [$start, $end])
            ->when($onlySalesId !== null, fn ($q) => $q->where('sales_id', $onlySalesId))
            ->groupBy('sales_id')
            ->get()
            ->keyBy('sales_id');

        // Realisasi Kuantitas per sales, product, dan unit dari SO berstatus 'completed'
        $itemRealizations = SalesOrderItem::select(
                'sales_orders.sales_id',
                'sales_order_items.product_id',
                'sales_order_items.product_unit_id',
                DB::raw('SUM(sales_order_items.qty) as actual_qty')
            )
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->where('sales_orders.status', 'completed')
            ->where('sales_order_items.status', '!=', 'out_of_stock')
            ->whereBetween('sales_orders.order_date', [$start, $end])
            ->when($onlySalesId !== null, fn ($q) => $q->where('sales_orders.sales_id', $onlySalesId))
            ->groupBy('sales_orders.sales_id', 'sales_order_items.product_id', 'sales_order_items.product_unit_id')
            ->get();

        $totalQtyBySales = [];
        $qtyBySalesProductUnit = [];
        $qtyBySalesProduct = [];

        foreach ($itemRealizations as $row) {
            $sId = (int) $row->sales_id;
            $pId = (int) $row->product_id;
            $uId = (int) $row->product_unit_id;
            $qty = (float) $row->actual_qty;

            $totalQtyBySales[$sId] = ($totalQtyBySales[$sId] ?? 0) + $qty;
            $qtyBySalesProduct[$sId][$pId] = ($qtyBySalesProduct[$sId][$pId] ?? 0) + $qty;
            $qtyBySalesProductUnit[$sId][$pId][$uId] = ($qtyBySalesProductUnit[$sId][$pId][$uId] ?? 0) + $qty;
        }

        $rows = [];
        foreach ($salesUsers as $sales) {
            $target = $targetsBySales->get($sales->id);
            $oStat = $orderStats->get($sales->id);

            $targetRevenue = $target ? (float) $target->target_revenue : 0.0;
            $targetQty = $target ? (float) $target->target_qty : 0.0;
            $actualRevenue = $oStat ? (float) $oStat->actual_revenue : 0.0;
            $actualQty = (float) ($totalQtyBySales[$sales->id] ?? 0);
            $completedOrders = $oStat ? (int) $oStat->completed_orders : 0;
            $pendingOrders = $oStat ? (int) $oStat->pending_orders : 0;

            // Hitung target spesifik per item produk
            $itemTargets = [];
            $totalEstimatedIncentive = 0.0;
            $sumItemTargetQty = 0.0;
            $sumItemActualQty = 0.0;

            if ($target && $target->items->isNotEmpty()) {
                foreach ($target->items as $tItem) {
                    $pId = (int) $tItem->product_id;
                    $uId = $tItem->product_unit_id ? (int) $tItem->product_unit_id : null;
                    $itemTargetQty = (float) $tItem->target_qty;
                    $incentivePerUnit = (float) $tItem->incentive_per_unit;

                    $itemActualQty = $uId !== null
                        ? (float) ($qtyBySalesProductUnit[$sales->id][$pId][$uId] ?? 0)
                        : (float) ($qtyBySalesProduct[$sales->id][$pId] ?? 0);

                    $itemPercent = $itemTargetQty > 0 ? round(($itemActualQty / $itemTargetQty) * 100, 1) : 0.0;
                    $itemAchieved = $itemTargetQty > 0 && $itemActualQty >= $itemTargetQty;
                    $estimatedIncentive = $itemAchieved ? round($itemActualQty * $incentivePerUnit, 0) : 0.0;

                    $totalEstimatedIncentive += $estimatedIncentive;
                    $sumItemTargetQty += $itemTargetQty;
                    $sumItemActualQty += $itemActualQty;

                    $itemTargets[] = [
                        'id' => $tItem->id,
                        'product_id' => $pId,
                        'product_name' => $tItem->product?->name ?? 'Produk',
                        'product_unit_id' => $uId,
                        'unit_name' => $tItem->unit?->unit_name ?? 'Semua Satuan',
                        'target_qty' => $itemTargetQty,
                        'actual_qty' => $itemActualQty,
                        'remaining_qty' => max(0, $itemTargetQty - $itemActualQty),
                        'percent' => $itemPercent,
                        'is_achieved' => $itemAchieved,
                        'incentive_per_unit' => $incentivePerUnit,
                        'estimated_incentive' => $estimatedIncentive,
                    ];
                }

                // Jika target_qty header belum diisi manual, gunakan akumulasi item target
                if ($targetQty <= 0 && $sumItemTargetQty > 0) {
                    $targetQty = $sumItemTargetQty;
                    $actualQty = $sumItemActualQty;
                }
            }

            $qtyPercent = $targetQty > 0 ? round(($actualQty / $targetQty) * 100, 1) : 0.0;

            if (!empty($itemTargets)) {
                $avgItemPercent = round(array_sum(array_column($itemTargets, 'percent')) / count($itemTargets), 1);
                $overallPercent = $avgItemPercent;
            } else {
                $overallPercent = $qtyPercent;
            }

            $hasTarget = $targetQty > 0 || count($itemTargets) > 0;
            $allItemsAchieved = empty($itemTargets) || collect($itemTargets)->every(fn ($i) => $i['is_achieved']);
            $isAchieved = $hasTarget
                && ($targetQty <= 0 || $actualQty >= $targetQty)
                && $allItemsAchieved;

            $rows[] = [
                'target_id' => $target?->id,
                'sales_id' => $sales->id,
                'sales_name' => $sales->name,
                'sales_phone' => $sales->phone,
                'is_active' => (bool) $sales->is_active,
                'period_month' => $periodMonth,
                'target_revenue' => $targetRevenue,
                'target_qty' => $targetQty,
                'actual_revenue' => $actualRevenue,
                'actual_qty' => $actualQty,
                'remaining_revenue' => max(0, $targetRevenue - $actualRevenue),
                'remaining_qty' => max(0, $targetQty - $actualQty),
                'revenue_percent' => 0.0,
                'qty_percent' => $qtyPercent,
                'overall_percent' => $overallPercent,
                'completed_orders' => $completedOrders,
                'pending_orders' => $pendingOrders,
                'has_target' => $hasTarget,
                'is_achieved' => $isAchieved,
                'item_targets' => $itemTargets,
                'total_estimated_incentive' => $totalEstimatedIncentive,
                'notes' => $target?->notes,
            ];
        }

        usort($rows, function ($a, $b) {
            if ($b['overall_percent'] !== $a['overall_percent']) {
                return $b['overall_percent'] <=> $a['overall_percent'];
            }
            return $b['actual_revenue'] <=> $a['actual_revenue'];
        });

        return $rows;
    }
}
