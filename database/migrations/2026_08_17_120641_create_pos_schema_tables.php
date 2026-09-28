<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Update users table with role and phone
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('kasir')->after('email'); // admin, kasir, sales, gudang
            $table->string('phone')->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('phone');
        });

        // Customers with 4 Tiers: eceran, tukang, kontraktor, grosir
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->enum('tier', ['eceran', 'tukang', 'kontraktor', 'grosir'])->default('eceran');
            $table->decimal('credit_limit', 15, 2)->default(0); // Batas maksimal piutang
            $table->decimal('current_debt', 15, 2)->default(0); // Total piutang berjalan
            $table->timestamps();
        });

        // Categories
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->timestamps();
        });

        // Brands
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        // Products
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->unique();
            $table->string('barcode')->nullable()->index();
            $table->string('name');
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->integer('min_stock')->default(5);
            $table->decimal('stock_physical', 12, 2)->default(0); // Stok fisik aktual di toko/gudang (dalam base unit)
            $table->decimal('stock_booked', 12, 2)->default(0);   // Stok di-booking oleh sales order
            $table->json('specifications')->nullable();           // Watt, Volt, Panjang, Warna, Fitting dll
            $table->string('image_url')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Product Units (Multi Satuan & 4 Tier Harga)
        Schema::create('product_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('unit_name'); // Meter, Roll, Pcs, Dus, Batang, Ikat
            $table->decimal('conversion_ratio', 10, 2)->default(1); // 1 Roll = 50 Meter, 1 Dus = 12 Pcs
            $table->decimal('cost_price', 15, 2)->default(0);       // HPP / Modal
            $table->decimal('price_retail', 15, 2)->default(0);     // 1. Harga Eceran (Umum)
            $table->decimal('price_technician', 15, 2)->default(0); // 2. Harga Tukang / Teknisi
            $table->decimal('price_contractor', 15, 2)->default(0); // 3. Harga Kontraktor / Proyek
            $table->decimal('price_wholesale', 15, 2)->default(0);  // 4. Harga Grosir / Toko Mitra
            $table->boolean('is_base_unit')->default(false);        // Satuan terkecil (misal Meter / Pcs)
            $table->timestamps();
        });

        // Sales Orders (Pesanan dari Sales Lapangan)
        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id();
            $table->string('so_number')->unique();
            $table->foreignId('sales_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->date('order_date');
            $table->date('delivery_date')->nullable();
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->enum('payment_type', ['cash', 'transfer', 'tempo'])->default('cash');
            $table->enum('status', ['pending', 'confirmed', 'packed', 'delivered', 'completed', 'cancelled'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Sales Order Items
        Schema::create('sales_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_order_id')->constrained('sales_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_unit_id')->constrained('product_units')->cascadeOnDelete();
            $table->decimal('qty', 10, 2);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });

        // Transactions (Faktur Penjualan Toko / Kasir / Konversi SO)
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('sales_order_id')->nullable()->constrained('sales_orders')->nullOnDelete();
            $table->foreignId('cashier_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->decimal('total_gross', 15, 2)->default(0);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('total_net', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('change_amount', 15, 2)->default(0);
            $table->enum('payment_method', ['cash', 'transfer', 'qris', 'tempo'])->default('cash');
            $table->enum('payment_status', ['lunas', 'tempo'])->default('lunas');
            $table->date('due_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Transaction Items
        Schema::create('transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_unit_id')->constrained('product_units')->cascadeOnDelete();
            $table->decimal('qty', 10, 2);
            $table->decimal('conversion_ratio', 10, 2)->default(1);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->decimal('cost_price', 15, 2)->default(0);
            $table->timestamps();
        });

        // Debts (Buku Piutang / Bon Proyek)
        Schema::create('debts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->decimal('total_debt', 15, 2);
            $table->decimal('remaining_debt', 15, 2);
            $table->date('due_date');
            $table->enum('status', ['unpaid', 'partial', 'paid'])->default('unpaid');
            $table->timestamps();
        });

        // Debt Payments (Cicilan / Pelunasan Piutang)
        Schema::create('debt_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('debt_id')->constrained('debts')->cascadeOnDelete();
            $table->foreignId('collector_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->enum('payment_method', ['cash', 'transfer'])->default('cash');
            $table->date('payment_date');
            $table->string('proof_url')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Stock Adjustments (Penyesuaian Stok / Opname)
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('type', ['in', 'out', 'adjustment'])->default('adjustment');
            $table->decimal('qty_change', 10, 2);
            $table->string('reason');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('debt_payments');
        Schema::dropIfExists('debts');
        Schema::dropIfExists('transaction_items');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('sales_order_items');
        Schema::dropIfExists('sales_orders');
        Schema::dropIfExists('product_units');
        Schema::dropIfExists('products');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('customers');
        
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'phone', 'is_active']);
        });
    }
};
