<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'invoice_number',
        'sales_order_id',
        'cashier_id',
        'customer_id',
        'total_gross',
        'discount',
        'total_net',
        'paid_amount',
        'change_amount',
        'payment_method',
        'payment_status',
        'due_date',
        'notes',
    ];

    protected $casts = [
        'total_gross' => 'decimal:2',
        'discount' => 'decimal:2',
        'total_net' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'change_amount' => 'decimal:2',
        'due_date' => 'date',
    ];

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function salesOrder()
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function items()
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function debt()
    {
        return $this->hasOne(Debt::class);
    }
}
