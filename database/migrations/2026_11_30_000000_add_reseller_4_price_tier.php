<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $tierId = DB::table('price_tiers')->where('code', 'reseller_4')->value('id');

        if (!$tierId) {
            $tierId = DB::table('price_tiers')->insertGetId([
                'code' => 'reseller_4',
                'name' => 'Reseller 4',
                'description' => 'Mitra Reseller level 4',
                'sort_order' => 7,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $reseller3Id = DB::table('price_tiers')->where('code', 'reseller_3')->value('id');
        $units = DB::table('product_units')->get();

        foreach ($units as $unit) {
            $exists = DB::table('product_unit_prices')
                ->where('product_unit_id', $unit->id)
                ->where('price_tier_id', $tierId)
                ->exists();

            if (!$exists) {
                $fallbackPrice = $reseller3Id
                    ? DB::table('product_unit_prices')
                        ->where('product_unit_id', $unit->id)
                        ->where('price_tier_id', $reseller3Id)
                        ->value('price')
                    : null;

                DB::table('product_unit_prices')->insert([
                    'product_unit_id' => $unit->id,
                    'price_tier_id' => $tierId,
                    'price' => (float) ($fallbackPrice ?? $unit->price_wholesale ?? $unit->price_retail ?? 0),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('price_tiers')->where('code', 'reseller_4')->delete();
    }
};

