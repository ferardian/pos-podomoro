<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesTargetItem extends Model
{
    protected $fillable = [
        'sales_target_id',
        'product_id',
        'product_unit_id',
        'target_qty',
        'incentive_per_unit',
    ];

    protected $casts = [
        'target_qty' => 'decimal:2',
        'incentive_per_unit' => 'decimal:2',
    ];

    public function salesTarget()
    {
        return $this->belongsTo(SalesTarget::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function unit()
    {
        return $this->belongsTo(ProductUnit::class, 'product_unit_id');
    }
}

