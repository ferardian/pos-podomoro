<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('sales_id')->nullable()->after('tier')->constrained('users')->nullOnDelete();
        });

        // Backfill sales_id dari SalesOrder terakhir (non-cancelled) untuk pelanggan yang sudah pernah order
        $latestSalesByCustomer = DB::table('sales_orders')
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('customer_id')
            ->whereNotNull('sales_id')
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->get(['customer_id', 'sales_id'])
            ->unique('customer_id');

        foreach ($latestSalesByCustomer as $row) {
            DB::table('customers')
                ->where('id', $row->customer_id)
                ->whereNull('sales_id')
                ->update(['sales_id' => $row->sales_id]);
        }
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sales_id');
        });
    }
};
