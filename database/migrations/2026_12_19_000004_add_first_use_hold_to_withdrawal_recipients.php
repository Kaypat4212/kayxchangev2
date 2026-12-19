<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('withdrawal_recipients')) return;

        $addFirstUsedAt = !Schema::hasColumn('withdrawal_recipients', 'first_used_at');
        $addHoldUntil = !Schema::hasColumn('withdrawal_recipients', 'first_use_hold_until');
        if ($addFirstUsedAt || $addHoldUntil) {
            Schema::table('withdrawal_recipients', function (Blueprint $table) use ($addFirstUsedAt, $addHoldUntil): void {
                if ($addFirstUsedAt) {
                    $table->timestamp('first_used_at')->nullable();
                }
                if ($addHoldUntil) {
                    $table->timestamp('first_use_hold_until')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('withdrawal_recipients')) return;
        $columns = array_values(array_filter(
            ['first_used_at', 'first_use_hold_until'],
            fn (string $column): bool => Schema::hasColumn('withdrawal_recipients', $column)
        ));
        if ($columns) Schema::table('withdrawal_recipients', fn (Blueprint $table) => $table->dropColumn($columns));
    }
};
