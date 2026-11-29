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

    /**
     * Hitung progres target vs realisasi (SO berstatus completed) untuk periode YYYY-MM.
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

        $targetsBySales = static::where('period_month', $periodMonth)
            ->when($onlySalesId !== null, fn ($q) => $q->where('sales_id', $onlySalesId))
            ->get()
            ->keyBy('sales_id');

        // Realisasi Omset & jumlah SO selesai (hanya status = 'completed')
        $orderStats = SalesOrder::select(
                'sales_id',
                DB::raw("SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END) as actual_revenue"),
                DB::raw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders"),
                DB::raw("SUM(CASE WHEN status IN ('pending', 'confirmed', 'processing') THEN 1 ELSE 0 END) as pending_orders")
            )
            ->whereBetween('order_date', [$start, $end])
            ->when($onlySalesId !== null, fn ($q) => $q->where('sales_id', $onlySalesId))
            ->groupBy('sales_id')
            ->get()
            ->keyBy('sales_id');

        // Realisasi Kuantitas (Galon/Dus/Kemasan) dari SO berstatus 'completed'
        $qtyStats = SalesOrderItem::select(
                'sales_orders.sales_id',
                DB::raw('SUM(sales_order_items.qty) as actual_qty')
            )
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->where('sales_orders.status', 'completed')
            ->whereBetween('sales_orders.order_date', [$start, $end])
            ->when($onlySalesId !== null, fn ($q) => $q->where('sales_orders.sales_id', $onlySalesId))
            ->groupBy('sales_orders.sales_id')
            ->get()
            ->keyBy('sales_id');

        $rows = [];
        foreach ($salesUsers as $sales) {
            $target = $targetsBySales->get($sales->id);
            $oStat = $orderStats->get($sales->id);
            $qStat = $qtyStats->get($sales->id);

            $targetRevenue = $target ? (float) $target->target_revenue : 0.0;
            $targetQty = $target ? (float) $target->target_qty : 0.0;
            $actualRevenue = $oStat ? (float) $oStat->actual_revenue : 0.0;
            $actualQty = $qStat ? (float) $qStat->actual_qty : 0.0;
            $completedOrders = $oStat ? (int) $oStat->completed_orders : 0;
            $pendingOrders = $oStat ? (int) $oStat->pending_orders : 0;

            $revenuePercent = $targetRevenue > 0 ? round(($actualRevenue / $targetRevenue) * 100, 1) : 0.0;
            $qtyPercent = $targetQty > 0 ? round(($actualQty / $targetQty) * 100, 1) : 0.0;

            $activeMetrics = ($targetRevenue > 0 ? 1 : 0) + ($targetQty > 0 ? 1 : 0);
            $overallPercent = $activeMetrics > 0
                ? round((($targetRevenue > 0 ? $revenuePercent : 0) + ($targetQty > 0 ? $qtyPercent : 0)) / $activeMetrics, 1)
                : 0.0;

            $hasTarget = $targetRevenue > 0 || $targetQty > 0;
            $isAchieved = $hasTarget
                && ($targetRevenue <= 0 || $actualRevenue >= $targetRevenue)
                && ($targetQty <= 0 || $actualQty >= $targetQty);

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
                'revenue_percent' => $revenuePercent,
                'qty_percent' => $qtyPercent,
                'overall_percent' => $overallPercent,
                'completed_orders' => $completedOrders,
                'pending_orders' => $pendingOrders,
                'has_target' => $hasTarget,
                'is_achieved' => $isAchieved,
                'notes' => $target?->notes,
            ];
        }

        // Urutkan berdasarkan persentase pencapaian tertinggi, lalu realisasi omset tertinggi
        usort($rows, function ($a, $b) {
            if ($b['overall_percent'] !== $a['overall_percent']) {
                return $b['overall_percent'] <=> $a['overall_percent'];
            }
            return $b['actual_revenue'] <=> $a['actual_revenue'];
        });

        return $rows;
    }
}

