<?php

namespace Tests\Feature\Saas;

use Modules\Management\SaaSManagement\Plan\Database\Models\Model as Plan;
use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;
use Tests\TenancyTestCase;

/** English / Bangla on the platform's own pages: marketing home, policies, help and signup. */
class MarketingLanguageTest extends TenancyTestCase
{
    private const BANGLA = '/[\x{0985}-\x{09B9}]/u';       // Bangla letters (not the ৳ sign)

    /** The page's visible text and attributes without its styles, scripts and the "বাং" switch */
    private function text(string $html): string
    {
        return preg_replace(['~<(style|script)\b.*?</\1>~s', '~<span class="lang".*?</span>~s'], '', $html);
    }

    public function test_english_is_the_default_and_bangla_is_one_click_away(): void
    {
        $this->get($this->centralUrl('/'))->assertOk()
            ->assertSee('<html lang="en">', false)->assertSee('Simple, clear pricing')->assertCookieMissing('lang');
        $this->get($this->centralUrl('/') . '?lang=bn')->assertOk()
            ->assertSee('<html lang="bn">', false)->assertSee('প্রাইসিং')->assertSee('৯৯৯')->assertDontSee('Simple, clear pricing');
    }

    public function test_english_pages_have_no_bangla_left(): void
    {
        foreach (['/', '/packages/basic', '/packages/medium', '/packages/pro', '/terms', '/privacy', '/refund', '/help'] as $path) {
            $res = $this->get($this->centralUrl($path) . '?lang=en')->assertOk()
                ->assertSee('<html lang="en">', false)->assertPlainCookie('lang', 'en');

            // The demo shop names are data, not page text: no demo shops exist here
            preg_match_all(self::BANGLA, $this->text($res->getContent()), $found);
            $this->assertSame([], $found[0], "Bangla text left on $path");
        }
    }

    public function test_english_home_shows_prices_in_ordinary_digits(): void
    {
        $this->get($this->centralUrl('/') . '?lang=en')->assertOk()->assertSee('৳999')->assertDontSee('৯৯৯')->assertSee('Simple, clear pricing');
    }

    public function test_the_choice_is_remembered_and_can_be_changed_back(): void
    {
        $this->withUnencryptedCookie('lang', 'en')->get($this->centralUrl('/'))->assertOk()->assertSee('Simple, clear pricing');
        $this->withUnencryptedCookie('lang', 'en')->get($this->centralUrl('/') . '?lang=bn')->assertOk()
            ->assertSee('সহজ, স্বচ্ছ দাম')->assertPlainCookie('lang', 'bn');
    }

    public function test_unknown_language_falls_back_to_english(): void
    {
        foreach (['?lang=xx', '?lang[]=bn'] as $query) {
            $this->get($this->centralUrl('/') . $query)->assertOk()->assertSee('<html lang="en">', false)->assertCookieMissing('lang');
        }
    }

    public function test_plan_names_in_the_domain_text_come_from_the_plans(): void
    {
        // Every plan has it
        Plan::query()->get()->each(fn ($p) => $p->update(['limits' => ['custom_domain' => true] + $p->limits]));
        $this->get($this->centralUrl('/') . '?lang=bn')->assertOk()->assertSee('সব প্ল্যানে নিজের ডোমেইন')->assertDontSee('Growth');
        $this->get($this->centralUrl('/help') . '?lang=en')->assertOk()->assertSee('Yes, on every plan.');

        // A plan added later without it: the plans that have it are named, and the new one is on the page
        Plan::create(['name' => 'Mini', 'slug' => 'mini', 'package' => 'basic', 'price_monthly' => 199, 'price_yearly' => 1990,
            'trial_days' => 14, 'is_active' => true, 'sort_order' => 99, 'limits' => ['custom_domain' => false]]);
        $this->get($this->centralUrl('/') . '?lang=bn')->assertOk()->assertSee('/signup?plan=mini', false)->assertSee('Basic, Medium ও Professional প্ল্যানে নিজের ডোমেইন');
        $this->get($this->centralUrl('/') . '?lang=en')->assertOk()->assertSee('Yes, on the Basic, Medium and Professional plans.');

        // One plan, then none
        Plan::whereNotIn('slug', ['pro'])->get()->each(fn ($p) => $p->update(['limits' => ['custom_domain' => false] + $p->limits]));
        $this->get($this->centralUrl('/help') . '?lang=en')->assertOk()->assertSee('Yes, on the Professional plan.');
        Plan::where('slug', 'pro')->first()->update(['limits' => ['custom_domain' => false]]);
        $this->get($this->centralUrl('/'))->assertOk()->assertDontSee('mybrand.com');
        $this->get($this->centralUrl('/help') . '?lang=bn')->assertOk()->assertDontSee('নিজের ডোমেইন');
    }

    public function test_signup_messages_follow_the_language(): void
    {
        $url = $this->centralUrl('/api/saas/check-slug?slug=admin');

        $this->getJson($url, ['X-Lang' => 'en'])->assertOk()->assertJsonPath('data.message', 'This name is reserved. Please choose another.');
        $this->getJson($url)->assertOk()->assertJsonPath('data.message', 'This name is reserved. Please choose another.');
        $this->getJson($url, ['X-Lang' => 'bn'])->assertOk()->assertJsonPath('data.message', 'এই নামটি সংরক্ষিত, অন্য নাম দিন।');
    }

    public function test_a_shop_home_page_ignores_the_marketing_language_link(): void
    {
        $this->withoutVite();
        $shop = Tenant::factory()->create(['slug' => 'lang-shop']);

        $this->get($this->shopUrl($shop, '/') . '?lang=en')->assertOk()->assertCookieMissing('lang');
    }

    /** Every text in the views can be changed under Admin → Website, and has an English version. */
    public function test_every_site_text_is_in_the_catalogue(): void
    {
        $known = collect(config('site_content.groups'))->pluck('keys')->flatten()->all();
        $used  = [];
        foreach (\Illuminate\Support\Facades\File::allFiles(resource_path('views/saas')) as $file) {
            preg_match_all("/site_text\\('((?:[^'\\\\]|\\\\.)*)'/u", $file->getContents(), $found);
            array_push($used, ...array_map('stripslashes', $found[1]));
        }
        preg_match_all('/\bt\(\s*"([^"]+)"/u', file_get_contents(resource_path('js/frontend/Pages/Saas/Signup.vue')), $found);
        $used = array_diff(array_unique([...$used, ...$found[1], ...config('site_content.pages')]), ['লোকাল ডেভেলপমেন্ট, ডেমো ওয়েবসাইট:', 'ভাষা', 'আনলিমিটেড']);

        $this->assertNotEmpty($used);
        $this->assertSame([], array_values(array_diff($used, $known)), 'add these to config/site_content.php');

        $english = json_decode(file_get_contents(base_path('lang/en.json')), true);
        $faq     = array_merge(...config('site_content.faq'));
        foreach ([...$known, ...$faq] as $key) {
            $this->assertTrue(isset($english[$key]) || !preg_match(self::BANGLA, $key), "No English for: $key");
        }
    }
}
