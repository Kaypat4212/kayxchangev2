<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('buy_trades') || Schema::hasColumn('buy_trades', 'crypto_amount')) return;

        Schema::table('buy_trades', function (Blueprint $table) {
            $table->decimal('crypto_amount', 36, 18)->nullable()->after('usd_amount');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('buy_trades') && Schema::hasColumn('buy_trades', 'crypto_amount')) {
            Schema::table('buy_trades', function (Blueprint $table) {
                $table->dropColumn('crypto_amount');
            });
        }
    }
};
