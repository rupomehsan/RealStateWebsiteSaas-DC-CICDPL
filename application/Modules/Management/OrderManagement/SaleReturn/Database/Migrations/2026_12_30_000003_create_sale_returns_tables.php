<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Goods and money given back on an order (App\Support\SaleReturns) */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sale_returns')) {
            Schema::create('sale_returns', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable()->index();   // SaaS: owning shop
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->decimal('amount', 14, 2)->default(0);
                $table->string('method', 20)->nullable();                       // cash, bkash … or "due": taken off what is still to be paid
                $table->unsignedBigInteger('payment_id')->nullable();
                $table->boolean('closes_order')->default(false);                // with this one everything has come back
                $table->string('note', 500)->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamp('undone_at')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('sale_return_items')) {
            Schema::create('sale_return_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable()->index();
                $table->unsignedBigInteger('sale_return_id')->nullable()->index();
                $table->unsignedBigInteger('order_item_id')->nullable()->index();
                $table->integer('quantity')->default(0);
                $table->string('condition', 10)->nullable();                    // good = back into the stock, damaged = lost
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_return_items');
        Schema::dropIfExists('sale_returns');
    }
};
