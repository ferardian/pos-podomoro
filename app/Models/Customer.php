<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Customer extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'address',
        'latitude',
        'longitude',
        'maps_url',
        'tier',
        'sales_id',
        'credit_limit',
        'current_debt',
    ];

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'current_debt' => 'decimal:2',
    ];

    public function salesOrders()
    {
        return $this->hasMany(SalesOrder::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function debts()
    {
        return $this->hasMany(Debt::class);
    }

    public function sales()
    {
        return $this->belongsTo(User::class, 'sales_id');
    }

    /**
     * Hitung tanggal order terakhir & status follow-up (2-3 minggu tidak order) untuk koleksi pelanggan.
     */
    public static function attachOrderActivity($customers)
    {
        $soDates = DB::table('sales_orders')
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('customer_id')
            ->selectRaw('customer_id, MAX(COALESCE(order_date, DATE(created_at))) as last_date')
            ->groupBy('customer_id')
            ->pluck('last_date', 'customer_id');

        $trxDates = DB::table('transactions')
            ->whereNotNull('customer_id')
            ->selectRaw('customer_id, MAX(DATE(created_at)) as last_date')
            ->groupBy('customer_id')
            ->pluck('last_date', 'customer_id');

        $today = Carbon::now()->startOfDay();

        return $customers->map(function ($customer) use ($soDates, $trxDates, $today) {
            $d1 = $soDates[$customer->id] ?? null;
            $d2 = $trxDates[$customer->id] ?? null;
            $lastDate = null;

            if ($d1 && $d2) {
                $lastDate = $d1 >= $d2 ? $d1 : $d2;
            } else {
                $lastDate = $d1 ?: $d2;
            }

            $daysSince = $lastDate
                ? (int) Carbon::parse($lastDate)->startOfDay()->diffInDays($today)
                : null;

            $isWalkIn = strtolower(trim((string) $customer->name)) === 'pelanggan umum';
            if ($isWalkIn) {
                $status = 'ok';
            } elseif ($daysSince === null) {
                $status = 'never';
            } elseif ($daysSince >= 21) {
                $status = 'critical'; // 3+ minggu
            } elseif ($daysSince >= 14) {
                $status = 'warning'; // 2 minggu
            } else {
                $status = 'ok';
            }

            $customer->setAttribute('last_order_date', $lastDate);
            $customer->setAttribute('days_since_last_order', $daysSince);
            $customer->setAttribute('follow_up_status', $status);

            return $customer;
        });
    }

    /**
     * Ringkasan pelanggan yang perlu di-follow-up (tidak order >= 2 minggu atau belum pernah order).
     */
    public static function getFollowUpSummary(int $limit = 10): array
    {
        $all = static::attachOrderActivity(static::with('sales:id,name,role')->orderBy('name')->get());

        $needFollowUp = $all->filter(fn ($c) => in_array($c->follow_up_status, ['critical', 'warning', 'never'], true))
            ->sortByDesc(function ($c) {
                return match ($c->follow_up_status) {
                    'critical' => 100000 + (int) ($c->days_since_last_order ?? 0),
                    'warning' => 50000 + (int) ($c->days_since_last_order ?? 0),
                    'never' => 1000,
                    default => 0,
                };
            })
            ->values();

        return [
            'total_need_followup' => $needFollowUp->count(),
            'count_2_weeks' => $needFollowUp->where('follow_up_status', 'warning')->count(),
            'count_3_weeks_plus' => $needFollowUp->where('follow_up_status', 'critical')->count(),
            'count_never_ordered' => $needFollowUp->where('follow_up_status', 'never')->count(),
            'customers' => $needFollowUp->take($limit)->values(),
        ];
    }
}
