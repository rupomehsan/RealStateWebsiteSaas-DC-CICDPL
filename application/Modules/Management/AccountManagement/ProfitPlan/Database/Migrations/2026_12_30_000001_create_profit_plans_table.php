<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The numbers a shop typed into its profit calculator: one row per shop */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('profit_plans')) {
            Schema::create('profit_plans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable()->unique();   // SaaS: owning shop
                $table->json('data')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('profit_plans');
    }
};
