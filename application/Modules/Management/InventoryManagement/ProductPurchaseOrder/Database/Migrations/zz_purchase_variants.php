<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Purchases list products and their variants; receiving one puts them into the stock */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_purchase_order_products') && !Schema::hasColumn('product_purchase_order_products', 'variant_id')) {
            Schema::table('product_purchase_order_products', fn (Blueprint $table) => $table->unsignedBigInteger('variant_id')->nullable()->index());
        }
        if (Schema::hasTable('product_purchase_orders') && !Schema::hasColumn('product_purchase_orders', 'received_at')) {
            DB::statement("ALTER TABLE product_purchase_orders MODIFY order_status ENUM('pending','received','cancelled') NULL");
            Schema::table('product_purchase_orders', fn (Blueprint $table) => $table->timestamp('received_at')->nullable());
        }
    }

    public function down(): void
    {
    }
};
