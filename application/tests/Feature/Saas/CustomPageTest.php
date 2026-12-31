<?php

namespace Tests\Feature\Saas;

use Modules\Management\FAQManagement\FAQ\Database\Models\Model as Faq;
use Tests\TenancyTestCase;

/** Professional: the FAQ and the owner's Custom Pages have pages of their own, linked in the footer. */
class CustomPageTest extends TenancyTestCase
{
    public function test_faq_and_custom_pages_open_in_their_own_shop_only(): void
    {
        $this->withoutVite();
        $shop  = $this->makeTenant('pg-a', 'active', 'pro');
        $other = $this->makeTenant('pg-b', 'active', 'pro');
        $basic = $this->makeTenant('pg-c', 'active', 'basic');
        $this->makeOwner($shop);

        $this->get($this->shopUrl($shop))->assertInertia(fn ($p) => $p->has('shop.info', 0)->has('shop.pages', 0));

        $api = fn (array $data) => $this->freshAuth()->withToken($this->loginToken($shop))->postJson($this->shopUrl($shop, 'api/v1/custom-pages/store'), $data);
        $api(['page_title' => 'Return policy', 'description' => '<p>Within 3 days</p>', 'meta_title' => '', 'meta_keyword' => ''])->assertCreated();
        $api(['page_title' => 'FAQ', 'description' => 'x'])->assertCreated();
        $api(['page_title' => 'No text', 'description' => ''])->assertStatus(422);
        tenancy()->runAs($shop, function () {
            Faq::create(['question' => 'Second?', 'answer' => 'B', 'display_order' => 2, 'is_active' => 'yes']);
            Faq::create(['question' => 'First?', 'answer' => 'A', 'display_order' => 1, 'is_active' => 'yes']);
            Faq::create(['question' => 'Hidden?', 'answer' => 'C', 'is_active' => 'no']);
            \App\Support\ShopCache::bump();
        });

        $this->get($this->shopUrl($shop, 'page/faq'))->assertOk()->assertInertia(fn ($p) => $p->component('Themes/Business/Page', false)
            ->has('faqs', 2)->where('faqs.0.question', 'First?')->where('shop.info', ['faq'])
            ->where('shop.pages.0.slug', 'return-policy')->where('shop.pages.1.slug', 'faq-2'));
        $this->get($this->shopUrl($shop, 'page/return-policy'))->assertOk()->assertInertia(fn ($p) => $p->where('page.content', '<p>Within 3 days</p>'));
        $this->get($this->shopUrl($other, 'page/return-policy'))->assertNotFound();
        $this->get($this->shopUrl($basic, 'page/faq'))->assertNotFound();
    }

    public function test_the_menus_of_website_management_have_pages_and_banners(): void
    {
        $this->withoutVite();
        $shop = $this->makeTenant('pg-d', 'active', 'pro');
        $this->makeOwner($shop);
        $save = fn (string $path, array $data) => $this->freshAuth()->withToken($this->loginToken($shop))->postJson($this->shopUrl($shop, "api/v1/$path/store"), $data);
        $open = fn (string $name) => $this->get($this->shopUrl($shop, "page/$name"));

        foreach (['about', 'outlets', 'videos', 'terms', 'privacy'] as $name) {
            $open($name)->assertNotFound();
        }

        $save('outlets', ['title' => 'Dhanmondi', 'address' => 'Road 5', 'video_link' => '', 'map' => '<iframe src="https://www.google.com/maps/embed?pb=1"></iframe>'])->assertCreated();
        $save('video-galleries', ['title' => 'Film', 'source' => 'https://youtu.be/abcdefghijk'])->assertCreated();
        $save('video-galleries', ['title' => 'Bad', 'source' => 'javascript:alert(1)'])->assertCreated();
        $save('about-pages', ['section_title' => 'Us', 'section_description' => '<p>Hi</p>'])->assertCreated();
        $save('terms-and-policies', ['terms' => '<p>Rules</p>', 'privacy_policy' => '<p><br></p>'])->assertCreated();

        $open('outlets')->assertOk()->assertInertia(fn ($p) => $p->where('page.outlets.0.map', 'https://www.google.com/maps/embed?pb=1')->where('shop.info', ['about', 'outlets', 'videos', 'terms']));
        $open('videos')->assertInertia(fn ($p) => $p->has('page.videos', 1));
        $open('about')->assertInertia(fn ($p) => $p->where('page.parts.0.section_title', 'Us'));
        $open('terms')->assertInertia(fn ($p) => $p->where('page.content', '<p>Rules</p>'));
        $open('privacy')->assertNotFound();

        $here = now('Asia/Dhaka');
        $save('promotional-banners', ['heading' => 'Now', 'url' => '/shop', 'end_at' => $here->copy()->addHour()->format('Y-m-d\TH:i')])->assertCreated();
        $save('promotional-banners', ['heading' => 'Over', 'end_at' => $here->copy()->subHour()->format('Y-m-d\TH:i')])->assertCreated();
        $save('promotional-banners', ['heading' => 'Later', 'started_at' => $here->copy()->addHour()->format('Y-m-d\TH:i')])->assertCreated();
        $save('side-banners', ['title' => 'Side', 'banner_img' => 'a.jpg', 'banner_link' => '/shop'])->assertCreated();
        $this->get($this->shopUrl($shop))->assertInertia(fn ($p) => $p->has('promos', 1)->where('promos.0.heading', 'Now')->has('sides', 1)->where('shop.popup', null));
        $save('promotional-banners', ['heading' => 'Hello', 'place' => 'popup', 'url' => '/shop'])->assertCreated();
        $save('promotional-banners', ['heading' => 'Bad', 'place' => 'roof'])->assertStatus(422);
        $this->get($this->shopUrl($shop))->assertInertia(fn ($p) => $p->has('promos', 1)->where('shop.popup.heading', 'Hello'));
        $this->get($this->shopUrl($shop, 'shop'))->assertInertia(fn ($p) => $p->has('sides', 1));
    }

    public function test_about_and_policies_are_one_page_each_and_a_category_can_be_featured(): void
    {
        $this->withoutVite();
        $shop = $this->makeTenant('pg-e', 'active', 'pro');
        $this->makeOwner($shop);
        $api = fn (string $path, array $data) => $this->freshAuth()->withToken($this->loginToken($shop))->postJson($this->shopUrl($shop, "api/v1/$path"), $data);

        $slug = $api('terms-and-policies/store', ['terms' => '<p>A</p>', 'privacy_policy' => '<p>P</p>'])->assertCreated()->json('data.slug');
        $api("terms-and-policies/update/$slug", ['terms' => '<p>B</p>', 'privacy_policy' => '<p><br></p>'])->assertSuccessful();
        $this->get($this->shopUrl($shop, 'page/terms'))->assertInertia(fn ($p) => $p->where('page.content', '<p>B</p>')->where('shop.info', ['terms']));
        $this->get($this->shopUrl($shop, 'page/privacy'))->assertNotFound();

        $api('about-pages/store', ['section_title' => 'Old'])->assertCreated();
        $api('about-pages/store', ['section_title' => 'New'])->assertCreated();
        $this->get($this->shopUrl($shop, 'page/about'))->assertInertia(fn ($p) => $p->has('page.parts', 1)->where('page.parts.0.section_title', 'New'));

        $api('product-categories/store', ['category_name' => 'Shirts', 'is_featured' => '1'])->assertCreated();
        $api('product-categories/store', ['category_name' => 'Socks'])->assertCreated();
        $this->get($this->shopUrl($shop))->assertInertia(fn ($p) => $p->where('shop.categories', fn ($list) => collect($list)->pluck('is_featured', 'category_name')->map(fn ($v) => (int) $v)->all() === ['Shirts' => 1, 'Socks' => 0]));
    }
}
