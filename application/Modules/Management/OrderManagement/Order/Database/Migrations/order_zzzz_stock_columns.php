<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Which variant was sold, what it had cost, and whether the order holds goods of the stock ("taken") or gave them back ("back") */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('order_items') && !Schema::hasColumn('order_items', 'variant_id')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->unsignedBigInteger('variant_id')->nullable()->index();
                $table->decimal('unit_cost', 12, 2)->nullable();
            });
        }
        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'stock_state')) {
            Schema::table('orders', fn (Blueprint $table) => $table->string('stock_state', 10)->nullable());
            // counter sales already took their goods; older website orders never did and stay empty
            DB::table('orders')->where('source', 'pos')->update(['stock_state' => DB::raw("IF(order_status IN ('returned','cancelled'), 'back', 'taken')")]);
        }
    }

    public function down(): void
    {
    }
};
