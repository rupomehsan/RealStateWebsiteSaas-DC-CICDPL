<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Where a promotional banner is shown: "page" (the home page) or "popup" (a window when the website opens) */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('promotional_banners') && !Schema::hasColumn('promotional_banners', 'place')) {
            Schema::table('promotional_banners', fn (Blueprint $table) => $table->string('place', 10)->nullable()->after('heading'));
        }
    }

    public function down(): void
    {
        Schema::table('promotional_banners', fn (Blueprint $table) => $table->dropColumn('place'));
    }
};
