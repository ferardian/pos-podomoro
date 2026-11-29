<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ubah users.role dari ENUM menjadi VARCHAR(30) agar mendukung role 'driver'
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('kasir')->change();
        });

        Schema::table('sales_orders', function (Blueprint $table) {
            $table->foreignId('driver_id')->nullable()->after('sales_id')->constrained('users')->nullOnDelete();
            $table->timestamp('delivered_at')->nullable()->after('notes');
            $table->foreignId('delivered_by')->nullable()->after('delivered_at')->constrained('users')->nullOnDelete();
            $table->string('delivery_notes')->nullable()->after('delivered_by');
            $table->string('delivery_proof_path')->nullable()->after('delivery_notes');
            $table->timestamp('payment_confirmed_at')->nullable()->after('delivery_proof_path');
            $table->foreignId('payment_confirmed_by')->nullable()->after('payment_confirmed_at')->constrained('users')->nullOnDelete();
            $table->decimal('paid_amount', 15, 2)->default(0)->after('payment_confirmed_by');
        });
    }

    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('driver_id');
            $table->dropConstrainedForeignId('delivered_by');
            $table->dropConstrainedForeignId('payment_confirmed_by');
            $table->dropColumn([
                'delivered_at',
                'delivery_notes',
                'delivery_proof_path',
                'payment_confirmed_at',
                'paid_amount',
            ]);
        });
    }
};

