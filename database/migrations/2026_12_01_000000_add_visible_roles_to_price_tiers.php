<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('price_tiers', function (Blueprint $table) {
            $table->json('visible_roles')->nullable()->after('sort_order');
        });

        // Default: Ecer, Retail, Strata tampil di Admin/Kasir/Sales; Reseller 1-4 hanya di Admin/Owner
        DB::table('price_tiers')
            ->whereIn('code', ['ecer', 'retail', 'strata'])
            ->update(['visible_roles' => json_encode(['admin', 'kasir', 'sales'])]);

        DB::table('price_tiers')
            ->whereIn('code', ['reseller_1', 'reseller_2', 'reseller_3', 'reseller_4'])
            ->update(['visible_roles' => json_encode(['admin'])]);
    }

    public function down(): void
    {
        Schema::table('price_tiers', function (Blueprint $table) {
            $table->dropColumn('visible_roles');
        });
    }
};

