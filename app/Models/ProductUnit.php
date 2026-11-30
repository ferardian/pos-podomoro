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

    protected $appends = ['prices_by_tier'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function tierPrices()
    {
        return $this->hasMany(ProductUnitPrice::class);
    }

    public function getPricesByTierAttribute(): array
    {
        $map = [
            'ecer' => (float) ($this->price_retail ?? 0),
            'retail' => (float) ($this->price_retail ?? 0),
            'strata' => (float) ($this->price_contractor ?? $this->price_retail ?? 0),
            'reseller_1' => (float) ($this->price_technician ?? $this->price_retail ?? 0),
            'reseller_2' => (float) ($this->price_wholesale ?? $this->price_retail ?? 0),
            'reseller_3' => (float) ($this->price_wholesale ?? $this->price_retail ?? 0),
            'reseller_4' => (float) ($this->price_wholesale ?? $this->price_retail ?? 0),
        ];

        if ($this->relationLoaded('tierPrices')) {
            foreach ($this->tierPrices as $tp) {
                $code = $tp->priceTier?->code;
                if ($code) {
                    $map[$code] = (float) $tp->price;
                }
            }
        }

        return $map;
    }

    public function syncTierPrices(array $pricesByTier): void
    {
        $tiers = PriceTier::pluck('id', 'code');
        foreach ($pricesByTier as $code => $price) {
            if (isset($tiers[$code])) {
                ProductUnitPrice::updateOrCreate(
                    [
                        'product_unit_id' => $this->id,
                        'price_tier_id' => $tiers[$code],
                    ],
                    [
                        'price' => (float) ($price ?? 0),
                    ]
                );
            }
        }
    }
}
