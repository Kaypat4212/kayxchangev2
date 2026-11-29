<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('virtual_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 40)->unique();
            $table->string('card_name', 80);
            $table->string('cardholder_name', 120);
            $table->string('brand', 30)->default('Visa');
            $table->string('currency', 3)->default('USD');
            $table->text('card_details')->nullable();
            $table->decimal('balance_usd', 14, 2)->default(0);
            $table->string('status', 20)->default('active');
            $table->string('provider', 40)->default('manual');
            $table->string('provider_reference', 120)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('virtual_card_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('virtual_card_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 40)->unique();
            $table->string('type', 12);
            $table->string('status', 20)->default('pending');
            $table->string('requested_card_name', 80)->nullable();
            $table->decimal('requested_usd', 14, 2)->default(0);
            $table->decimal('credited_usd', 14, 2)->nullable();
            $table->decimal('fx_rate_ngn', 14, 4)->default(0);
            $table->decimal('service_fee_ngn', 14, 2)->default(0);
            $table->decimal('funding_fee_ngn', 14, 2)->default(0);
            $table->decimal('total_ngn', 14, 2)->default(0);
            $table->text('customer_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'type', 'created_at']);
        });

        Schema::create('virtual_card_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('virtual_card_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('virtual_card_orders')->nullOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 40);
            $table->decimal('amount_usd', 14, 2)->default(0);
            $table->decimal('amount_ngn', 14, 2)->default(0);
            $table->decimal('balance_before_usd', 14, 2)->nullable();
            $table->decimal('balance_after_usd', 14, 2)->nullable();
            $table->string('reference', 40)->nullable();
            $table->text('description');
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('virtual_card_activities');
        Schema::dropIfExists('virtual_card_orders');
        Schema::dropIfExists('virtual_cards');
    }
};
