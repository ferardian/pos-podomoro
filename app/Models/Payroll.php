<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    protected $fillable = [
        'payroll_number',
        'user_id',
        'period_month',
        'base_salary',
        'meal_allowance',
        'transport_allowance',
        'sales_incentive',
        'other_bonus',
        'deductions',
        'total_salary',
        'incentive_details',
        'status',
        'paid_at',
        'cashbox_id',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'base_salary' => 'decimal:2',
        'meal_allowance' => 'decimal:2',
        'transport_allowance' => 'decimal:2',
        'sales_incentive' => 'decimal:2',
        'other_bonus' => 'decimal:2',
        'deductions' => 'decimal:2',
        'total_salary' => 'decimal:2',
        'incentive_details' => 'array',
        'paid_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function cashbox()
    {
        return $this->belongsTo(Cashbox::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

