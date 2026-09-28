<?php

use App\Models\Location;
use App\Models\Product;
use App\Models\ProductLocation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Locations Table
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g. Gudang Utama (Pusat), Toko Display (Kasir)
            $table->string('code')->unique(); // e.g. GDG-01, TKO-01
            $table->enum('type', ['warehouse', 'store', 'other'])->default('warehouse');
            $table->string('address')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        // 2. Product Stock per Location Table
        Schema::create('product_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            $table->decimal('stock_physical', 12, 2)->default(0);
            $table->decimal('min_stock', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'location_id']);
        });

        // 3. Add location_id to goods_receipts
        Schema::table('goods_receipts', function (Blueprint $table) {
            $table->foreignId('location_id')->nullable()->after('receiver_id')->constrained('locations')->nullOnDelete();
        });

        // 4. Stock Transfers Table
        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('transfer_number')->unique(); // e.g. TRF-20260820-0001
            $table->foreignId('from_location_id')->constrained('locations')->cascadeOnDelete();
            $table->foreignId('to_location_id')->constrained('locations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('transfer_date');
            $table->enum('status', ['completed', 'pending', 'cancelled'])->default('completed');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 5. Stock Transfer Items Table
        Schema::create('stock_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_transfer_id')->constrained('stock_transfers')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_unit_id')->nullable()->constrained('product_units')->nullOnDelete();
            $table->decimal('qty', 12, 2);
            $table->decimal('conversion_ratio', 10, 2)->default(1);
            $table->decimal('base_qty', 12, 2);
            $table->timestamps();
        });

        // 6. Seed Default Locations & Initial Product Location Balances
        $defaultGudang = DB::table('locations')->insertGetId([
            'name' => 'Gudang Utama (Pusat)',
            'code' => 'GDG-01',
            'type' => 'warehouse',
            'address' => 'Gudang Depo Podo Moro Mineral',
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $defaultToko = DB::table('locations')->insertGetId([
            'name' => 'Toko Display (Kasir)',
            'code' => 'TKO-01',
            'type' => 'store',
            'address' => 'Rak Display Toko Depan',
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Seed all existing products to Gudang Utama with their current stock_physical
        $products = DB::table('products')->get();
        foreach ($products as $p) {
            DB::table('product_locations')->insert([
                'product_id' => $p->id,
                'location_id' => $defaultGudang,
                'stock_physical' => $p->stock_physical,
                'min_stock' => $p->min_stock ?? 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('product_locations')->insert([
                'product_id' => $p->id,
                'location_id' => $defaultToko,
                'stock_physical' => 0,
                'min_stock' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Update existing goods_receipts location_id to defaultGudang
        DB::table('goods_receipts')->update(['location_id' => $defaultGudang]);
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_items');
        Schema::dropIfExists('stock_transfers');

        Schema::table('goods_receipts', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
            $table->dropColumn('location_id');
        });

        Schema::dropIfExists('product_locations');
        Schema::dropIfExists('locations');
    }
};
