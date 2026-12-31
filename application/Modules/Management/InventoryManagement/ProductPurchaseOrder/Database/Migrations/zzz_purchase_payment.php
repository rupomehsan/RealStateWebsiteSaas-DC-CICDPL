<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** How much of a purchase was paid at once, from where and when */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_purchase_orders', function (Blueprint $table) {
            Schema::hasColumn('product_purchase_orders', 'paid_amount') || $table->decimal('paid_amount', 14, 2)->nullable();
            Schema::hasColumn('product_purchase_orders', 'paid_from') || $table->string('paid_from', 20)->nullable();
            Schema::hasColumn('product_purchase_orders', 'paid_at') || $table->timestamp('paid_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('product_purchase_orders', fn (Blueprint $table) => $table->dropColumn(['paid_amount', 'paid_from', 'paid_at']));
    }
};
