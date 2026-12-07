<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ubah locations.type menjadi string(30) agar mendukung tipe 'canvasser', dan tambahkan user_id
        Schema::table('locations', function (Blueprint $table) {
            $table->string('type', 30)->default('warehouse')->change();
            $table->foreignId('user_id')->nullable()->after('is_default')->constrained('users')->nullOnDelete();
        });

        // Tambahkan order_source ('sales_to' | 'canvasser') & location_id pada sales_orders
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->string('order_source', 30)->default('sales_to')->after('sales_id');
            $table->foreignId('location_id')->nullable()->after('order_source')->constrained('locations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('location_id');
            $table->dropColumn('order_source');
        });

        Schema::table('locations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
