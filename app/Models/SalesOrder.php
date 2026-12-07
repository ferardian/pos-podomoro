<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesOrder extends Model
{
    protected $fillable = [
        'so_number',
        'sales_id',
        'order_source',
        'location_id',
        'driver_id',
        'customer_id',
        'order_date',
        'delivery_date',
        'total_amount',
        'payment_type',
        'status',
        'notes',
        'delivered_at',
        'delivered_by',
        'delivery_notes',
        'delivery_proof_path',
        'payment_confirmed_at',
        'payment_confirmed_by',
        'paid_amount',
    ];

    protected $casts = [
        'order_date' => 'date',
        'delivery_date' => 'date',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'delivered_at' => 'datetime',
        'payment_confirmed_at' => 'datetime',
    ];

    public function sales()
    {
        return $this->belongsTo(User::class, 'sales_id');
    }

    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function deliveredByUser()
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }

    public function paymentConfirmedByUser()
    {
        return $this->belongsTo(User::class, 'payment_confirmed_by');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(SalesOrderItem::class);
    }

    public function transaction()
    {
        return $this->hasOne(Transaction::class);
    }
}
