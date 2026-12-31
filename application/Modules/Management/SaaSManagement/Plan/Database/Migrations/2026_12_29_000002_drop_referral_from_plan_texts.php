<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The referral (MLM) pages are put away for now (config/packages.php), so the price card stops promising them. */
return new class extends Migration
{
    public function up(): void
    {
        $gone   = ['রেফারেল কমিশন (MLM)', 'ওয়ালেট ও উত্তোলনের অনুরোধ', 'Referral commission (MLM)', 'Wallet and withdrawal requests'];
        $titles = ['ব্লগ ও রেফারেল' => 'ব্লগ', 'Blog and referral' => 'Blog'];

        foreach (DB::table('plans')->whereNotNull('features')->get(['id', 'features']) as $plan) {
            $groups = json_decode($plan->features, true) ?: [];
            foreach ($groups as &$group) {
                foreach ($group['items'] ?? [] as $lang => $items) {
                    $group['items'][$lang] = implode("\n", array_diff(explode("\n", (string) $items), $gone));
                }
                foreach ($group['title'] ?? [] as $lang => $title) {
                    $group['title'][$lang] = $titles[$title] ?? $title;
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
