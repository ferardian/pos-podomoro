<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductUnitPrice extends Model
{
    protected $fillable = [
        'product_unit_id',
        'price_tier_id',
        'price',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    public function productUnit()
    {
        return $this->belongsTo(ProductUnit::class);
    }

    public function priceTier()
    {
        return $this->belongsTo(PriceTier::class);
    }
}

