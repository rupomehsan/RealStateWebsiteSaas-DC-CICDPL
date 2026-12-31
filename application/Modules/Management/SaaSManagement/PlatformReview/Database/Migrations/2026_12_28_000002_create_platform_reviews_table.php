<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Central: what shop owners say about the platform, shown on the package pages. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->nullable()->index();      // null = on every package page
            $table->string('name', 80);
            $table->string('business', 120)->nullable();
            $table->string('website', 200)->nullable();
            $table->json('text');                                   // {"bn": "...", "en": "..."}
            $table->unsignedTinyInteger('rating')->default(5);
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_reviews');
    }
};
