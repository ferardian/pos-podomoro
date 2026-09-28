<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('units')) {
            Schema::create('units', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->timestamps();
            });
        }

        // Auto-seed standard units + existing units from product_units table
        $standardUnits = ['Pcs', 'Meter', 'Roll', 'Dus', 'Box', 'Batang', 'Set', 'Pack', 'Kg', 'Liter', 'Pasang', 'Lembar'];
        
        // Get existing unit_names from product_units if table exists
        if (Schema::hasTable('product_units')) {
            $existingProductUnits = DB::table('product_units')
                ->whereNotNull('unit_name')
                ->where('unit_name', '!=', '')
                ->distinct()
                ->pluck('unit_name')
                ->toArray();
            
            $standardUnits = array_unique(array_merge($standardUnits, $existingProductUnits));
        }

        foreach ($standardUnits as $unitName) {
            $cleanName = trim($unitName);
            if ($cleanName !== '') {
                DB::table('units')->insertOrIgnore([
                    'name' => $cleanName,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
