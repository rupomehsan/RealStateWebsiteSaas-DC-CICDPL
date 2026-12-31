<?php

namespace Modules\Management\SaaSManagement\SiteContent\Database\Seeders;

use App\Support\SiteContent;
use Illuminate\Database\Seeder as SeederClass;

/**
 * Global seeder: puts the marketing site's name, texts and questions into the database, where
 * Admin → Website changes them. The first words come from config/site_content.php and lang/en.json.
 *
 * Only what is missing is added, so seeding again never undoes the owner's changes:
 *   php artisan db:seed --class="Modules\Management\SaaSManagement\SiteContent\Database\Seeders\Seeder" --force
 *
 * The policy pages stay out on purpose: they are drafts, and say so, until the owner saves them.
 */
class Seeder extends SeederClass
{
    public function run(): void
    {
        SiteContent::put('brand', SiteContent::get('brand') ?: config('site_content.brand'));
        SiteContent::put('texts', array_replace_recursive(
            SiteContent::defaultTexts(),
            array_intersect_key(SiteContent::get('texts'), SiteContent::defaultTexts())      // texts no page uses any more go away
        ));
        SiteContent::put('faq', SiteContent::get('faq') ?: SiteContent::defaultFaq());
    }
}
