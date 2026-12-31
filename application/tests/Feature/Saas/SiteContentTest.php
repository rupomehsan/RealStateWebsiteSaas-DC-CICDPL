<?php

namespace Tests\Feature\Saas;

use Modules\Management\SaaSManagement\Plan\Database\Models\Model as Plan;
use Modules\Management\SaaSManagement\PlatformReview\Database\Models\Model as Review;
use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;
use Tests\TenancyTestCase;

/** Admin → Website, Reviews and Plans decide what the marketing site shows. */
class SiteContentTest extends TenancyTestCase
{
    private function api(string $method, string $path, array $body = [])
    {
        return $this->freshAuth()->withToken($this->platformToken())->json($method, $this->platformUrl($path), $body);
    }

    /** In Bangla, unless the address says otherwise (the site itself opens in English). */
    private function page(string $path)
    {
        return $this->get($this->centralUrl($path) . (str_contains($path, '?lang=') ? '' : '?lang=bn'))->assertOk();
    }

    public function test_only_a_platform_admin_can_change_the_site(): void
    {
        foreach ([['GET', 'site'], ['PUT', 'site/brand'], ['PUT', 'site/texts'], ['PUT', 'site/faq'], ['PUT', 'site/pages/terms'], ['POST', 'reviews'], ['DELETE', 'reviews/1']] as [$method, $path]) {
            $this->freshAuth()->json($method, $this->platformUrl($path))->assertUnauthorized();
        }
    }

    public function test_name_and_contact(): void
    {
        $this->api('PUT', 'site/brand', ['name' => 'Dokan Ghor', 'phone' => '01700-000000', 'whatsapp' => '8801700000000', 'address_en' => 'Dhaka'])->assertOk();

        $this->page('/')->assertSee('Dokan Ghor')->assertSee('tel:01700000000', false)->assertSee('https://wa.me/8801700000000', false)->assertSee('Dhaka');
        $this->page('/help')->assertSee('WhatsApp: 8801700000000')->assertDontSee('[নম্বর বসান]');

        $this->api('PUT', 'site/brand', ['facebook' => 'javascript:alert(1)'])->assertStatus(422);
        $this->api('PUT', 'site/brand', [])->assertOk();
        $this->page('/')->assertDontSee('Dokan Ghor')->assertDontSee('wa.me');
    }

    public function test_the_project_name_shows_everywhere_and_can_be_changed(): void
    {
        $this->withoutVite();
        $this->page('/')->assertSee('Real Estate SaaS')->assertSee('Websites for real estate companies')->assertDontSee('Laravel');
        $this->page('/admin')->assertSee('<title>Real Estate SaaS · Admin</title>', false);
        $this->page('/signup')->assertSee('<title>ওয়েবসাইট খুলুন — Real Estate SaaS</title>', false)
            ->assertSee('id="nav"', false)->assertSee('<footer>', false)->assertSee('id="signup-props"', false);   // the site's own header and footer

        $shop = $this->makeTenant('name-shop');
        $this->get($this->shopUrl($shop, '/admin'))->assertOk()->assertSee('<title>' . $shop->name . ' · Admin</title>', false);

        $mail = new \Modules\Mail\SaasNoticeMail('Hi', 'Text');
        $this->assertTrue($mail->build()->hasFrom(config('mail.from.address'), 'Real Estate SaaS'));

        // Another name does not keep the old long form
        $this->api('PUT', 'site/brand', ['name' => 'Dokan Ghor'])->assertOk();
        $this->page('/')->assertSee('Dokan Ghor')->assertDontSee('Websites for real estate companies')->assertDontSee('Real Estate SaaS');
        $this->page('/admin')->assertSee('<title>Dokan Ghor · Admin</title>', false);
    }

    public function test_seeder_fills_the_database_and_keeps_the_owners_changes(): void
    {
        $seed = fn () => $this->artisan('db:seed', ['--class' => \Modules\Management\SaaSManagement\SiteContent\Database\Seeders\Seeder::class, '--force' => true])->assertSuccessful();
        $seed();

        $texts = \App\Support\SiteContent::get('texts');
        $this->assertSame(collect(config('site_content.groups'))->pluck('keys')->flatten()->unique()->count(), count($texts));
        $this->assertSame('Real Estate SaaS', \App\Support\SiteContent::get('brand')['name']);
        $this->assertCount(7, \App\Support\SiteContent::get('faq'));

        // The page really reads the database, not the code
        $key = 'রিয়েল এস্টেট';
        $this->page('/')->assertSee($key)->assertSee('ওয়েবসাইট, নিজের হাতে')->assertSee('Professional প্ল্যানে');
        $this->page('/?lang=en')->assertSee('real estate')->assertSee('On the Professional plan');
        $this->api('PUT', 'site/texts', ['items' => [['key' => $key, 'bn' => 'আমার নিজের কথা', 'en' => 'my own words']]])->assertOk();
        $this->api('PUT', 'site/brand', ['name' => 'Dokan Ghor'])->assertOk();

        $seed();
        $this->page('/?lang=bn')->assertSee('আমার নিজের কথা')->assertSee('Dokan Ghor');
        $this->page('/?lang=en')->assertSee('my own words');
        $this->assertFalse($this->api('GET', 'site')->json('data.faq_changed'));
    }

    public function test_a_text_can_be_changed_per_language_and_put_back(): void
    {
        $key = 'সহজ, স্বচ্ছ দাম';
        $this->api('PUT', 'site/texts', ['items' => [['key' => $key, 'bn' => 'আমাদের দাম <b>', 'en' => 'Simple, clear pricing']]])->assertOk();

        $this->page('/')->assertSee('আমাদের দাম &lt;b&gt;', false)->assertDontSee($key);
        $this->page('/?lang=en')->assertSee('Simple, clear pricing');

        $this->api('PUT', 'site/texts', ['items' => [['key' => $key, 'bn' => '', 'en' => '']]])->assertOk();
        $this->withUnencryptedCookie('lang', 'bn')->page('/')->assertSee($key);
        $this->api('PUT', 'site/texts', ['items' => [['key' => 'not a text', 'bn' => 'x']]])->assertStatus(422);
    }

    public function test_changed_texts_keep_their_values(): void
    {
        $this->api('PUT', 'site/texts', ['items' => [['key' => ':days দিন ফ্রি ট্রায়াল শুরু করুন →', 'bn' => 'এখনই :days দিন ফ্রি', 'en' => null]]])->assertOk();
        $this->page('/')->assertSee('এখনই ১৪ দিন ফ্রি');
    }

    public function test_questions(): void
    {
        $this->assertCount(7, $this->api('GET', 'site')->assertOk()->json('data.faq'));

        $this->api('PUT', 'site/faq', ['items' => [['q' => ['bn' => 'ট্রায়াল কত দিন?', 'en' => ''], 'a' => ['bn' => ':days দিন', 'en' => '']]]])->assertOk();
        $this->page('/')->assertSee('ট্রায়াল কত দিন?')->assertSee('১৪ দিন')->assertDontSee('পেমেন্ট কীভাবে করব?');
        $this->page('/?lang=en')->assertSee('ট্রায়াল কত দিন?');                    // no English yet: better than an empty line

        $this->api('PUT', 'site/faq', ['items' => [['q' => ['bn' => ''], 'a' => ['bn' => 'x']]]])->assertStatus(422);
        $this->api('PUT', 'site/faq', ['items' => []])->assertOk();
        $this->withUnencryptedCookie('lang', 'bn')->page('/')->assertSee('পেমেন্ট কীভাবে করব?');
    }

    public function test_policy_page(): void
    {
        $this->page('/terms')->assertSee('খসড়া টেমপ্লেট');
        $original = collect($this->api('GET', 'site')->json('data.pages'))->firstWhere('page', 'terms');
        $this->assertStringContainsString(':grace_days', $original['bn']);
        $this->assertStringContainsString('1. The service', $original['en']);

        $this->api('PUT', 'site/pages/terms', ['bn' => '<h2>নিয়ম</h2><p>:grace_days দিন</p>', 'en' => ''])->assertOk();
        $this->page('/terms')->assertSee('<h2>নিয়ম</h2><p>' . config('tenancy.grace_days') . ' দিন</p>', false)->assertDontSee('খসড়া টেমপ্লেট');

        $this->api('PUT', 'site/pages/terms', ['bn' => '<p><br></p>', 'en' => ''])->assertOk();
        $this->page('/terms')->assertSee('খসড়া টেমপ্লেট');
        $this->api('PUT', 'site/pages/other', ['bn' => 'x'])->assertNotFound();
    }

    public function test_plan_words_and_most_popular_come_from_the_plan(): void
    {
        $id = $this->api('POST', 'plans', [
            'name' => 'Mega', 'slug' => 'mega', 'package' => 'pro', 'price_monthly' => 100, 'price_yearly' => 1100, 'trial_days' => 7, 'is_active' => true, 'sort_order' => 9, 'is_featured' => true,
            'tagline'  => ['bn' => 'বড় দোকানের জন্য', 'en' => 'For big shops'], 'highlights' => ['bn' => "এক\nদুই", 'en' => ''],
            'features' => [['title' => ['bn' => 'বিশেষ', 'en' => 'Special'], 'items' => ['bn' => "প্রথম সুবিধা\n\nদ্বিতীয় সুবিধা", 'en' => 'First benefit']]],
        ])->assertCreated()->json('data.id');

        $this->assertSame([$id], Plan::where('is_featured', true)->pluck('id')->all());
        $this->page('/')->assertSee('বড় দোকানের জন্য')->assertSee('/packages/mega', false)
            ->assertSee('১ মাস ফ্রি')->assertDontSee('২ মাস ফ্রি')                      // Mega saves one month only
            ->assertSee('৭ দিন ফ্রি ট্রায়াল');
        $this->page('/packages/mega')->assertSee('প্রথম সুবিধা')->assertSee('দ্বিতীয় সুবিধা');
        $this->page('/packages/mega?lang=en')->assertSee('First benefit')->assertSee('For big shops');
    }

    public function test_package_page_lists_every_open_shop_of_that_package(): void
    {
        $id = fn ($slug) => Plan::where('slug', $slug)->value('id');
        $this->page('/packages/medium')->assertSee('এই প্যাকেজের প্রথম সাইটটি হোক আপনার।');

        $shop = Tenant::factory()->create(['name' => 'Paid Shop', 'slug' => 'paid-shop', 'status' => 'active', 'plan_id' => $id('medium')]);
        Tenant::factory()->create(['name' => 'Trial Shop', 'slug' => 'trial-shop', 'status' => 'trialing', 'plan_id' => $id('medium')]);
        Tenant::factory()->create(['name' => 'Closed Shop', 'slug' => 'closed-shop', 'status' => 'suspended', 'plan_id' => $id('medium')]);
        Tenant::factory()->create(['name' => 'Pro Shop', 'slug' => 'pro-shop', 'status' => 'active', 'plan_id' => $id('pro')]);
        Tenant::factory()->create(['name' => 'The Demo', 'slug' => 'demo-medium', 'status' => 'active', 'plan_id' => $id('medium')]);

        $this->page('/packages/medium')->assertSee('এখন চলছে: ২টি সাইট')->assertSeeInOrder(['http://demo-medium.localhost', 'Paid Shop', 'Trial Shop', 'নিজের মতো কাস্টম ডিজাইন চান?'])
            ->assertSee('http://paid-shop.localhost', false)->assertDontSee('Closed Shop')->assertDontSee('নিজের ডোমেইন</i>', false)->assertDontSee('Pro Shop')->assertDontSee('The Demo');

        $this->page('/packages/medium')->assertDontSee('কাস্টম ডিজাইনের কথা বলুন');
        $this->api('PUT', 'site/brand', ['name' => 'Real Estate SaaS', 'whatsapp' => '01712-345678'])->assertOk();
        $this->page('/packages/medium')->assertSee('কাস্টম ডিজাইনের কথা বলুন')->assertSee('https://wa.me/8801712345678?text=', false);

        $this->api('POST', "tenants/{$shop->id}/on-site", ['show' => false])->assertOk();
        $this->page('/packages/medium')->assertDontSee('Paid Shop');
        $this->api('POST', "tenants/{$shop->id}/on-site", ['show' => true])->assertOk();
        $this->page('/packages/medium')->assertSee('Paid Shop');
    }

    public function test_reviews(): void
    {
        $medium = Plan::where('slug', 'medium')->value('id');
        $this->page('/packages/medium')->assertDontSee('গ্রাহকরা যা বলছেন');

        $id = $this->api('POST', 'reviews', ['name' => 'Karim', 'rating' => 4, 'plan_id' => $medium, 'text' => ['bn' => 'খুব সহজ <i>', 'en' => 'Very easy'], 'is_published' => true])->assertCreated()->json('data.id');
        $this->api('POST', 'reviews', ['name' => 'Everyone', 'rating' => 5, 'text' => ['en' => 'For all']])->assertCreated();
        $this->api('POST', 'reviews', ['name' => 'Empty', 'rating' => 5, 'text' => ['bn' => '']])->assertStatus(422);
        $this->api('POST', 'reviews', ['name' => 'Six', 'rating' => 6, 'text' => ['bn' => 'x']])->assertStatus(422);

        $this->page('/packages/medium')->assertSee('খুব সহজ &lt;i&gt;', false)->assertSee('Karim')->assertSee('Everyone');
        $this->page('/packages/pro')->assertDontSee('Karim')->assertSee('Everyone');

        $this->api('PUT', "reviews/$id", ['name' => 'Karim', 'rating' => 4, 'plan_id' => $medium, 'text' => ['bn' => 'x'], 'is_published' => false])->assertOk();
        $this->page('/packages/medium')->assertDontSee('Karim');
        $this->api('DELETE', "reviews/$id")->assertOk();
        $this->assertNull(Review::find($id));
    }

    public function test_main_site_has_no_shop_marketing_settings(): void
    {
        $this->getJson($this->centralUrl('/api/v1/public/marketing-config'))->assertOk()->assertExactJson(['status' => 'success', 'data' => []]);
    }

    public function test_package_page_is_for_plans_on_sale_and_the_main_site(): void
    {
        $this->get($this->centralUrl('/packages/nothing'))->assertNotFound();
        Plan::where('slug', 'basic')->update(['is_active' => false]);
        $this->get($this->centralUrl('/packages/basic'))->assertNotFound();

        $shop = Tenant::factory()->create(['slug' => 'pk-shop']);
        $this->get($this->shopUrl($shop, '/packages/pro'))->assertNotFound();
    }
}
