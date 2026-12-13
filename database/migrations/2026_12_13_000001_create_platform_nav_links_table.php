<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_nav_links', function (Blueprint $table) {
            $table->id();
            $table->string('label', 50);
            $table->string('url', 500);
            $table->string('icon', 60)->default('bi bi-link-45deg');
            $table->string('audience', 12)->default('all');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_nav_links');
    }
};
