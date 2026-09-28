<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductUnit extends Model
{
    protected $fillable = [
        'product_id',
        'unit_name',
        'conversion_ratio',
        'cost_price',
        'price_retail',
        'price_technician',
        'price_contractor',
        'price_wholesale',
        'is_base_unit',
    ];

    protected $casts = [
        'conversion_ratio' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'price_retail' => 'decimal:2',
        'price_technician' => 'decimal:2',
        'price_contractor' => 'decimal:2',
        'price_wholesale' => 'decimal:2',
        'is_base_unit' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
