<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Counter sales are orders with source "pos"; sale and payments know in which opening of the drawer they were made */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'pos_session_id')) {
            DB::statement("ALTER TABLE orders MODIFY source ENUM('website','mobile','whatsapp','phone','pos') NULL");
            Schema::table('orders', fn (Blueprint $table) => $table->unsignedBigInteger('pos_session_id')->nullable()->index());
        }
        if (Schema::hasTable('order_payments') && !Schema::hasColumn('order_payments', 'pos_session_id')) {
            Schema::table('order_payments', fn (Blueprint $table) => $table->unsignedBigInteger('pos_session_id')->nullable()->index());
        }
    }

    public function down(): void
    {
    }
};
