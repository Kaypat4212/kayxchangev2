<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('support_cases') && !Schema::hasColumn('support_cases', 'transaction_reference')) {
            Schema::table('support_cases', function (Blueprint $table): void {
                $table->string('transaction_reference', 160)->nullable()->after('crypto_deposit_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('support_cases') && Schema::hasColumn('support_cases', 'transaction_reference')) {
            Schema::table('support_cases', function (Blueprint $table): void {
                $table->dropColumn('transaction_reference');
            });
        }
    }
};
