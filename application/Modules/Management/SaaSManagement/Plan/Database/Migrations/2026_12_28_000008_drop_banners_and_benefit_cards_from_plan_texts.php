<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Banners and benefit cards are not on the Medium page (nor banners on the Basic one), so their price cards stop naming them. */
return new class extends Migration
{
    public function up(): void
    {
        $lines = [
            'হিরো সেকশন ও ব্যানার'    => 'হিরো সেকশন (ছবি বা ভিডিও)',
            'Hero section and banners' => 'Hero section (photo or video)',
        ];

        foreach (DB::table('plans')->whereIn('package', ['basic', 'medium'])->whereNotNull('features')->get(['id', 'package', 'features']) as $plan) {
            $groups = json_decode($plan->features, true) ?: [];
            foreach ($groups as &$group) {
                foreach ($group['items'] ?? [] as $lang => $items) {
                    $rows = explode("\n", (string) $items);
                    if ($plan->package === 'medium') {
                        $rows = array_diff($rows, ['বেনিফিট কার্ড', 'Benefit cards']);
                    }
                    $group['items'][$lang] = implode("\n", array_map(fn ($row) => $lines[$row] ?? $row, $rows));
                }
            }
            unset($group);
            DB::table('plans')->where('id', $plan->id)->update(['features' => json_encode($groups, JSON_UNESCAPED_UNICODE)]);
        }
    }

    public function down(): void
    {
        // Texts only: the owner edits them under Plans
    }
};
