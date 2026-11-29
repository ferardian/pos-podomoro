<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeSalaryConfig extends Model
{
    protected $fillable = [
        'user_id',
        'base_salary',
        'meal_allowance',
        'transport_allowance',
        'notes',
        'updated_by',
    ];

    protected $casts = [
        'base_salary' => 'decimal:2',
        'meal_allowance' => 'decimal:2',
        'transport_allowance' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

