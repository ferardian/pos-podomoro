<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_number')->unique(); // e.g. RET-20260817-0001
            $table->enum('return_type', ['sales_pos', 'sales_order', 'purchase_supplier']);
            $table->string('reference_number')->nullable(); // INV-..., SO-..., GR-...
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('customer_name')->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('supplier_name')->nullable();
            $table->date('return_date');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('total_refund_amount', 15, 2)->default(0);
            $table->enum('resolution_type', ['refund_cash', 'debt_deduction', 'replacement'])->default('refund_cash');
            $table->text('reason')->nullable();
            $table->enum('status', ['approved', 'completed'])->default('completed');
            $table->timestamps();
        });

        Schema::create('return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('return_id')->constrained('returns')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_unit_id')->nullable()->constrained('product_units')->nullOnDelete();
            $table->decimal('qty_returned', 12, 2);
            $table->decimal('conversion_ratio', 10, 2)->default(1);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->enum('condition', ['good_restock', 'damaged_claim'])->default('good_restock');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_items');
        Schema::dropIfExists('returns');
    }
};
