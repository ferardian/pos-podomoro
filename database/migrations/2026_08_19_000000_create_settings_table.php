<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Insert default store settings
        $defaults = [
            'store_name' => 'PODO MORO MINERAL',
            'store_tagline' => 'Distributor Air Minum Galon & Kemasan Higienis',
            'store_address' => 'Jl. Raya Podo Moro No. 12, Pekalongan',
            'store_phone' => '0812-3456-7890',
            'store_email' => 'podomoromineral@gmail.com',
            'receipt_footer' => "Terima kasih atas kunjungan Anda!\nMelayani pesan antar galon & air kemasan untuk rumah tangga, kantor, resto, dan warung/toko.",
            'invoice_terms' => "1. Pembayaran tempo wajib dilunasi sebelum tanggal jatuh tempo.\n2. Pembayaran transfer dianggap sah jika dana telah efektif masuk ke rekening toko.\n3. Galon kosong (pet/kemasan) wajib dikembalikan sesuai jumlah pengambilan galon isi.",
            'bank_info' => "BCA: 8830-123-456 a.n. PODO MORO MINERAL\nMANDIRI: 137-00-9876543-2 a.n. PODO MORO MINERAL",
            'default_print_format' => 'thermal', // thermal, invoice, dot_matrix
        ];

        foreach ($defaults as $key => $value) {
            DB::table('settings')->insert([
                'key' => $key,
                'value' => $value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
