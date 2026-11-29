<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sell_trades')) return;

        Schema::table('sell_trades', function (Blueprint $table): void {
            if (!Schema::hasColumn('sell_trades', 'provider_payment_id')) $table->string('provider_payment_id')->nullable()->unique();
            if (!Schema::hasColumn('sell_trades', 'provider_order_id')) $table->string('provider_order_id')->nullable()->unique();
            if (!Schema::hasColumn('sell_trades', 'provider_pay_currency')) $table->string('provider_pay_currency', 40)->nullable();
            if (!Schema::hasColumn('sell_trades', 'provider_pay_amount')) $table->decimal('provider_pay_amount', 30, 12)->nullable();
            if (!Schema::hasColumn('sell_trades', 'provider_payment_status')) $table->string('provider_payment_status', 40)->nullable();
            if (!Schema::hasColumn('sell_trades', 'provider_payment_data')) $table->json('provider_payment_data')->nullable();
            if (Schema::hasColumn('sell_trades', 'proof')) $table->string('proof')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('sell_trades')) return;
        Schema::table('sell_trades', function (Blueprint $table): void {
            foreach (['provider_payment_id', 'provider_order_id', 'provider_pay_currency', 'provider_pay_amount', 'provider_payment_status', 'provider_payment_data'] as $column) {
                if (Schema::hasColumn('sell_trades', $column)) $table->dropColumn($column);
            }
        });
    }
};
