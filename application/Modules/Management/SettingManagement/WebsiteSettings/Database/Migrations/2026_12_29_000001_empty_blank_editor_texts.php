<?php

use App\Support\PlainText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Boxes left empty in the text editor were saved as "<p><br></p>" and showed up in the shops. Only such blank values are emptied. */
return new class extends Migration
{
    private const COLUMNS = [
        'hero_sections' => 'description', 'banners' => 'description', 'benefit_cards' => 'description', 'how_it_works_steps' => 'description',
        'testimonials' => 'testimonial_text', 'f_a_qs' => 'answer', 'products' => 'short_description,description,specification,size_chart,warranty_policy',
        'product_categories' => 'description', 'reviews' => 'review_text,admin_response', 'blogs' => 'short_description,content,meta_description',
        'blog_categories' => 'description', 'custom_pages' => 'description,meta_description', 'orders' => 'delivery_address,special_notes,admin_notes',
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            foreach (explode(',', $columns) as $column) {
                if (!Schema::hasColumn($table, $column)) {
                    continue;
                }
                $rows = DB::table($table)->where($column, 'like', '<%')->whereRaw("CHAR_LENGTH(`$column`) < 2000")->pluck($column, 'id');
                $ids  = $rows->filter(fn ($value) => PlainText::isBlankHtml($value))->keys();
                if ($ids->isNotEmpty()) {
                    DB::table($table)->whereIn('id', $ids)->update([$column => '']);
                }
            }
        }
    }

    public function down(): void
    {
    }
};
