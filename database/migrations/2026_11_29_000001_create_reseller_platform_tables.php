<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reseller_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('business_name', 120);
            $table->string('support_email')->nullable();
            $table->string('website_url', 500)->nullable();
            $table->string('status', 24)->default('pending')->index();
            $table->decimal('markup_percent', 5, 2)->default(0);
            $table->unsignedInteger('monthly_request_limit')->default(1000);
            $table->boolean('api_enabled')->default(false);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('reseller_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reseller_profile_id')->constrained()->cascadeOnDelete();
            $table->string('external_reference', 80);
            $table->string('side', 8);
            $table->string('asset', 20)->index();
            $table->string('network', 40)->nullable();
            $table->decimal('amount', 28, 12);
            $table->string('customer_reference', 100)->nullable();
            $table->string('status', 24)->default('pending_review')->index();
            $table->decimal('quoted_ngn', 20, 2)->nullable();
            $table->text('admin_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['reseller_profile_id', 'external_reference']);
        });

        foreach ([
            'reseller_enabled' => ['Reseller platform', 'Enables reseller applications, panel access, and partner API.'],
        ] as $key => [$label, $description]) {
            DB::table('admin_settings')->updateOrInsert(['key' => $key], [
                'value' => '0', 'is_encrypted' => false, 'group' => 'general', 'label' => $label,
                'description' => $description, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reseller_orders');
        Schema::dropIfExists('reseller_profiles');
        DB::table('admin_settings')->where('key', 'reseller_enabled')->delete();
    }
};
