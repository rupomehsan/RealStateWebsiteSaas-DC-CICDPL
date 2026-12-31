<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Links of 100 characters were too short for a product address or a shared link */
return new class extends Migration
{
    private const LINKS = [
        'promotional_banners' => ['url', 'video_url'], 'side_banners' => ['banner_link', 'button_url'],
        'outlets' => ['video_link'], 'about_pages' => ['btn_link'],
    ];

    public function up(): void
    {
        foreach (self::LINKS as $table => $columns) {
            foreach ($columns as $column) {
                if (Schema::hasColumn($table, $column)) {
                    DB::statement("ALTER TABLE `$table` MODIFY `$column` VARCHAR(255) NULL");
                }
            }
        }
    }

    public function down(): void
    {
    }
};
