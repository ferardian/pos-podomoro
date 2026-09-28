<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goods_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number')->unique(); // e.g. GR-20260817-0001
            $table->string('supplier_name'); // e.g. PT Supreme Cable Indo
            $table->string('supplier_invoice_number')->nullable(); // e.g. SJ-SUP-9921
            $table->date('receipt_date');
            $table->foreignId('receiver_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('total_cost_amount', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('goods_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goods_receipt_id')->constrained('goods_receipts')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_unit_id')->nullable()->constrained('product_units')->nullOnDelete();
            $table->decimal('qty_received', 12, 2);
            $table->decimal('conversion_ratio', 10, 2)->default(1);
            $table->decimal('base_qty_added', 12, 2);
            $table->decimal('cost_price_per_unit', 15, 2)->default(0);
            $table->decimal('subtotal_cost', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_receipt_items');
        Schema::dropIfExists('goods_receipts');
    }
};
