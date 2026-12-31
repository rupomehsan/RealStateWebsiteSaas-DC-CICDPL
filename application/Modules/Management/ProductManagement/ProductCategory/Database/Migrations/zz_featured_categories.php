<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Featured categories make up the top menu of a Professional shop */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_categories') && !Schema::hasColumn('product_categories', 'is_featured')) {
            Schema::table('product_categories', fn (Blueprint $table) => $table->boolean('is_featured')->default(false)->after('display_order'));
        }
    }

    public function down(): void
    {
        Schema::table('product_categories', fn (Blueprint $table) => $table->dropColumn('is_featured'));
    }
};
