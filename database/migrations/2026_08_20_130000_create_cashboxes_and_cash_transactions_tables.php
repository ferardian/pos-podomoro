<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Cashboxes (Akun Kas & Bank) Table
        Schema::create('cashboxes', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g. Kas Utama (Kasir), Rekening BCA Toko, Kas Kecil (Petty Cash)
            $table->enum('type', ['cash', 'bank', 'other'])->default('cash');
            $table->string('account_number')->nullable(); // e.g. No Rekening Bank / No Akun
            $table->decimal('balance', 15, 2)->default(0);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        // 2. Cash Transactions (Mutasi Buku Kas Masuk/Keluar) Table
        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cashbox_id')->constrained('cashboxes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('type', ['in', 'out', 'transfer']);
            $table->string('category'); // e.g. Penjualan POS, Operasional & Utilitas, Gaji Karyawan, Transport, Perlengkapan, Transfer Kas
            $table->decimal('amount', 15, 2);
            $table->date('transaction_date');
            $table->string('reference_type')->nullable(); // e.g. transaction, debt_payment, expense, transfer
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 3. Seed Default Cashbox and Calculate Initial Balance from existing POS Cash transactions
        $cashSalesSum = DB::table('transactions')
            ->where('payment_method', 'cash')
            ->sum('total_net') ?? 0;

        $defaultCashboxId = DB::table('cashboxes')->insertGetId([
            'name' => 'Kas Utama (Kasir)',
            'type' => 'cash',
            'account_number' => 'KAS-01',
            'balance' => $cashSalesSum,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Seed existing transactions as cash transactions logs
        $existingCashTrx = DB::table('transactions')->where('payment_method', 'cash')->get();
        foreach ($existingCashTrx as $trx) {
            DB::table('cash_transactions')->insert([
                'cashbox_id' => $defaultCashboxId,
                'user_id' => $trx->cashier_id ?? 1,
                'type' => 'in',
                'category' => 'Penjualan Kasir POS',
                'amount' => $trx->total_net,
                'transaction_date' => date('Y-m-d', strtotime($trx->created_at)),
                'reference_type' => 'transaction',
                'reference_id' => $trx->id,
                'description' => "Penjualan Faktur {$trx->invoice_number}",
                'created_at' => $trx->created_at,
                'updated_at' => $trx->updated_at,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_transactions');
        Schema::dropIfExists('cashboxes');
    }
};
