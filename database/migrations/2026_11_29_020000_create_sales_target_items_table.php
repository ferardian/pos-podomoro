<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_target_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_target_id')->constrained('sales_targets')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_unit_id')->nullable()->constrained('product_units')->nullOnDelete();
            $table->decimal('target_qty', 12, 2)->default(0);
            $table->decimal('incentive_per_unit', 15, 2)->default(0);
            $table->timestamps();

            $table->index(['sales_target_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_target_items');
    }
};

