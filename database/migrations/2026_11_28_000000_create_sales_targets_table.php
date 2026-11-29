<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_id')->constrained('users')->cascadeOnDelete();
            $table->string('period_month', 7); // Format: YYYY-MM
            $table->decimal('target_revenue', 15, 2)->default(0);
            $table->decimal('target_qty', 12, 2)->default(0);
            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['sales_id', 'period_month']);
            $table->index('period_month');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_targets');
    }
};

