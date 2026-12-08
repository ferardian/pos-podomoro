<?php

use App\Models\PriceTier;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $defaultCodes = ['ecer', 'retail', 'strata'];
        $tiers = PriceTier::whereIn('code', $defaultCodes)->get();

        foreach ($tiers as $tier) {
            $roles = is_array($tier->visible_roles) ? $tier->visible_roles : ['admin'];
            if (!in_array('sales_canvasser', $roles, true)) {
                $roles[] = 'sales_canvasser';
                $tier->update(['visible_roles' => array_values(array_unique($roles))]);
            }
        }
    }

    public function down(): void
    {
        $tiers = PriceTier::all();
        foreach ($tiers as $tier) {
            if (is_array($tier->visible_roles)) {
                $filtered = array_values(array_filter(
                    $tier->visible_roles,
                    fn ($r) => $r !== 'sales_canvasser'
                ));
                $tier->update(['visible_roles' => $filtered]);
            }
        }
    }
};
