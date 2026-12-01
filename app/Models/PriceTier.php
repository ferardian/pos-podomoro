<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceTier extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'sort_order',
        'visible_roles',
        'is_active',
    ];

    protected $casts = [
        'visible_roles' => 'array',
        'is_active' => 'boolean',
    ];

    public function unitPrices()
    {
        return $this->hasMany(ProductUnitPrice::class);
    }

    public static function visibleForRole(?string $role)
    {
        $tiers = static::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        if (!$role || $role === 'admin') {
            return $tiers->values();
        }

        return $tiers->filter(function ($tier) use ($role) {
            $roles = $tier->visible_roles;
            if (!is_array($roles)) {
                return true;
            }
            return in_array($role, $roles, true);
        })->values();
    }
}
