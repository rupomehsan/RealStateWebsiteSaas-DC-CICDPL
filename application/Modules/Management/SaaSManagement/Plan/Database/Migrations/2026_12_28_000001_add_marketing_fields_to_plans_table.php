<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** What the pricing cards say about a plan. These words were in the page's code before. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->json('tagline')->nullable()->after('name');             // {"bn": "...", "en": "..."}
            $table->json('highlights')->nullable()->after('tagline');       // same, one point per line
            $table->json('features')->nullable()->after('highlights');      // [{title: {bn, en}, items: {bn, en}}] for the package page
            $table->boolean('is_featured')->default(false)->after('is_active');
        });

        foreach (config('site_content.plan_texts') as $package => $words) {
            DB::table('plans')->where('package', $package)->update(array_map(fn ($w) => json_encode($w, JSON_UNESCAPED_UNICODE), $words));
        }

        // The page used to mark the second of three or more plans as the most popular
        $ids = DB::table('plans')->where('is_active', true)->orderBy('sort_order')->pluck('id');
        DB::table('plans')->where('id', $ids->count() >= 3 ? $ids[1] : $ids->first())->update(['is_featured' => true]);
    }

    public function down(): void
    {
        Schema::table('plans', fn (Blueprint $table) => $table->dropColumn(['tagline', 'highlights', 'features', 'is_featured']));
    }
};
