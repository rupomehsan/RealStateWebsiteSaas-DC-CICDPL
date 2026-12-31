<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** One row per combination a product comes in (black / 52): its own stock, and its own price where that differs */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('product_combinations')) {
            Schema::create('product_combinations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable()->index();   // SaaS: owning shop
                $table->unsignedBigInteger('product_id')->nullable()->index();
                $table->string('combination', 32)->nullable();                  // md5 of the options: finds the row again
                $table->text('options')->nullable();                            // {"Color": "Black", "Size": "52"}; not a json column: that one forgets the order
                $table->string('sku', 100)->nullable()->index();
                $table->string('code', 100)->nullable()->index();               // barcode
                $table->decimal('regular_price', 12, 2)->nullable();            // empty: the price of the product
                $table->decimal('sales_price', 12, 2)->nullable();
                $table->decimal('cost', 12, 2)->nullable();
                $table->bigInteger('quantity')->nullable();                     // empty: not counted
                $table->string('image', 255)->nullable();
                $table->unsignedInteger('position')->default(0);
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
                $table->softDeletes();
            });
        }
        if (Schema::hasTable('products') && !Schema::hasColumn('products', 'price_from')) {
            Schema::table('products', function (Blueprint $table) {
                $table->decimal('price_from', 12, 2)->nullable();               // cheapest and dearest variant
                $table->decimal('price_to', 12, 2)->nullable();
            });
            // the old switch did nothing; from now on it means "has rows in product_combinations"
            Schema::hasColumn('products', 'has_variant') && DB::table('products')->update(['has_variant' => 0]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_combinations');
    }
};
