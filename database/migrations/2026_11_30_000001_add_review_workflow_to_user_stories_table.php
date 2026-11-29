<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_stories', function (Blueprint $table): void {
            $table->string('status', 20)->default('pending')->index()->after('caption');
            $table->text('review_note')->nullable()->after('status');
            $table->foreignId('reviewed_by')->nullable()->after('review_note')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            $table->timestamp('expires_at')->nullable()->change();
        });

        DB::table('user_stories')->update(['status' => 'approved']);
    }

    public function down(): void
    {
        DB::table('user_stories')->whereNull('expires_at')->update(['expires_at' => now()]);
        Schema::table('user_stories', function (Blueprint $table): void {
            $table->dropForeign(['reviewed_by']);
            $table->dropColumn(['status', 'review_note', 'reviewed_by', 'reviewed_at']);
            $table->timestamp('expires_at')->nullable(false)->change();
        });
    }
};
