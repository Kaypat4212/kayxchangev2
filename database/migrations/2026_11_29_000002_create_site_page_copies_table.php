<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('site_page_copies', function (Blueprint $table) {
            $table->id();
            $table->string('page_key', 100)->unique();
            $table->string('headline', 160)->nullable();
            $table->string('intro', 300)->nullable();
            $table->text('body')->nullable();
            $table->string('seo_title', 100)->nullable();
            $table->string('seo_description', 180)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_page_copies');
    }
};
