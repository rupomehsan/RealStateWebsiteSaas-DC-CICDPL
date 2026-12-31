<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Counter sales (POS): a sale is an ordinary order with source "pos"; pos_sessions is one opening of the cash drawer. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pos_sessions')) {
            Schema::create('pos_sessions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable()->index();   // SaaS: owning shop
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->unsignedBigInteger('outlet_id')->nullable();
                $table->decimal('opening_cash', 12, 2)->default(0);
                $table->decimal('expected_cash', 12, 2)->nullable();
                $table->decimal('closing_cash', 12, 2)->nullable();
                $table->string('note', 500)->nullable();
                $table->timestamp('opened_at')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_sessions');
    }
};
