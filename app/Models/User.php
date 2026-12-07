<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function canvasserLocation()
    {
        return $this->hasOne(Location::class, 'user_id');
    }

    public function salesOrders()
    {
        return $this->hasMany(SalesOrder::class, 'sales_id');
    }

    public function driverOrders()
    {
        return $this->hasMany(SalesOrder::class, 'driver_id');
    }

    public function salesTargets()
    {
        return $this->hasMany(SalesTarget::class, 'sales_id');
    }

    public function salaryConfig()
    {
        return $this->hasOne(EmployeeSalaryConfig::class);
    }

    public function payrolls()
    {
        return $this->hasMany(Payroll::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'cashier_id');
    }

    public function stockAdjustments()
    {
        return $this->hasMany(StockAdjustment::class);
    }

    public function debtPayments()
    {
        return $this->hasMany(DebtPayment::class, 'collector_id');
    }
}
