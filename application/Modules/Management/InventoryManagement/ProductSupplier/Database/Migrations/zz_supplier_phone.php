<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_suppliers') && !Schema::hasColumn('product_suppliers', 'phone')) {
            Schema::table('product_suppliers', fn (Blueprint $table) => $table->string('phone', 30)->nullable()->after('name'));
        }
    }

    public function down(): void
    {
    }
};
