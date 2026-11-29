<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->string('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('product_unit_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_unit_id')->constrained('product_units')->cascadeOnDelete();
            $table->foreignId('price_tier_id')->constrained('price_tiers')->cascadeOnDelete();
            $table->decimal('price', 15, 2)->default(0);
            $table->timestamps();

            $table->unique(['product_unit_id', 'price_tier_id']);
        });

        $now = now();
        $tiers = [
            ['code' => 'ecer', 'name' => 'Ecer', 'description' => 'Pembelian eceran satuan', 'sort_order' => 1],
            ['code' => 'retail', 'name' => 'Retail (10 - 60)', 'description' => 'Pembelian retail 10 - 60 unit', 'sort_order' => 2],
            ['code' => 'strata', 'name' => 'Strata (> 60)', 'description' => 'Pembelian strata di atas 60 unit', 'sort_order' => 3],
            ['code' => 'reseller_1', 'name' => 'Reseller 1 (< 100)', 'description' => 'Mitra Reseller level 1 (< 100)', 'sort_order' => 4],
            ['code' => 'reseller_2', 'name' => 'Reseller 2 (> 100)', 'description' => 'Mitra Reseller level 2 (> 100)', 'sort_order' => 5],
            ['code' => 'reseller_3', 'name' => 'Reseller 3 (> 400)', 'description' => 'Mitra Reseller level 3 (> 400)', 'sort_order' => 6],
        ];

        foreach ($tiers as $tier) {
            DB::table('price_tiers')->insert([
                ...$tier,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Migrasi harga unit produk yang sudah ada ke 6 tier
        $tierIds = DB::table('price_tiers')->pluck('id', 'code');
        $units = DB::table('product_units')->get();
        foreach ($units as $unit) {
            $mapping = [
                'ecer' => (float) ($unit->price_retail ?? 0),
                'retail' => (float) ($unit->price_retail ?? 0),
                'strata' => (float) ($unit->price_contractor ?? $unit->price_retail ?? 0),
                'reseller_1' => (float) ($unit->price_technician ?? $unit->price_retail ?? 0),
                'reseller_2' => (float) ($unit->price_wholesale ?? $unit->price_retail ?? 0),
                'reseller_3' => (float) ($unit->price_wholesale ?? $unit->price_retail ?? 0),
            ];
            foreach ($mapping as $code => $price) {
                DB::table('product_unit_prices')->insert([
                    'product_unit_id' => $unit->id,
                    'price_tier_id' => $tierIds[$code],
                    'price' => $price,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Ubah customers.tier dari ENUM lama menjadi VARCHAR(50) agar fleksibel
        Schema::table('customers', function (Blueprint $table) {
            $table->string('tier', 50)->default('ecer')->change();
        });

        DB::table('customers')->whereIn('tier', ['eceran', 'umum'])->update(['tier' => 'ecer']);
        DB::table('customers')->where('tier', 'tukang')->update(['tier' => 'reseller_1']);
        DB::table('customers')->where('tier', 'kontraktor')->update(['tier' => 'strata']);
        DB::table('customers')->where('tier', 'grosir')->update(['tier' => 'reseller_2']);
    }

    public function down(): void
    {
        Schema::dropIfExists('product_unit_prices');
        Schema::dropIfExists('price_tiers');
    }
};

