<?php

namespace Modules\Management\SaaSManagement\Plan\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;
use Modules\Management\SaaSManagement\Plan\Database\Models\Model as Plan;

/**
 * Global seeder. Prices are placeholders: set real ones from the platform panel.
 * One plan per package. To sell two sizes of a package, add another plan with
 * the same `package` value; no code changes are needed.
 */
class Seeder extends SeederClass
{
    public function run(): void
    {
        $plans = [
            ['slug' => 'basic', 'package' => 'basic', 'name' => 'Basic', 'price_monthly' => 499, 'price_yearly' => 4990, 'sort_order' => 1, 'limits' => [
                'custom_domain' => true, 'sms_notifications' => false,
            ]],
            ['slug' => 'medium', 'package' => 'medium', 'name' => 'Medium', 'price_monthly' => 999, 'price_yearly' => 9990, 'sort_order' => 2, 'limits' => [
                'custom_domain' => true, 'sms_notifications' => true,
            ]],
            ['slug' => 'pro', 'package' => 'pro', 'name' => 'Professional', 'price_monthly' => 1999, 'price_yearly' => 19990, 'sort_order' => 3, 'limits' => [
                'custom_domain' => true, 'sms_notifications' => true,
            ]],
        ];

        foreach ($plans as $plan) {
            // The platform owner manages plans in the panel: seeding again never undoes their changes
            if (Plan::where('slug', $plan['slug'])->exists() && !app()->environment('testing')) {
                continue;
            }
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan + config('site_content.plan_texts.' . $plan['package'])
                + ['trial_days' => 14, 'is_active' => true, 'is_featured' => $plan['slug'] === 'medium']);
        }

        // Old plan names: shops on them keep working, new shops can't choose them
        Plan::whereIn('slug', ['starter', 'growth'])->update(['is_active' => false]);
    }
}
