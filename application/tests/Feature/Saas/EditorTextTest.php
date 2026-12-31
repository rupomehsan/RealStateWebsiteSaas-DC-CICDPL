<?php

namespace Tests\Feature\Saas;

use App\Support\PlainText;
use Modules\Management\CMSManagement\Banner\Database\Models\Model as Banner;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Tests\TenancyTestCase;

/** Texts of the panel's editor are HTML: an empty box stays empty and plain places get words, not tags. */
class EditorTextTest extends TenancyTestCase
{
    public function test_words_without_tags(): void
    {
        $this->assertSame("One & two\nThree", PlainText::of('<p>One &amp;&nbsp;two</p><p><b>Three</b></p>'));
        $this->assertSame('One Three', PlainText::line('<p>One</p><p>Three</p>'));
        $this->assertSame('5 < 6', PlainText::of('5 < 6'));
        foreach (['<p><br></p>', '<p>&nbsp;</p>', '<br>', '<p style="x"><span></span></p>'] as $blank) {
            $this->assertTrue(PlainText::isBlankHtml($blank), $blank);
        }
        foreach (['', 'text', '<p>a</p>', '<p><img src="a.jpg"></p>', null, 5] as $kept) {
            $this->assertFalse(PlainText::isBlankHtml($kept));
        }
    }

    public function test_an_empty_box_is_saved_as_empty(): void
    {
        $shop = $this->makeTenant('ed-a', 'active', 'pro');
        $this->makeOwner($shop);
        $this->withToken($this->loginToken($shop))->postJson($this->shopUrl($shop, 'api/v1/banners/store'), ['title' => 'Sale', 'description' => '<p><br></p>', 'is_active' => 'yes', 'banner_image' => 'a.jpg'])->assertCreated();

        // only the picture is needed for a banner; the link may be a page of the shop
        $this->freshAuth()->withToken($this->loginToken($shop))->postJson($this->shopUrl($shop, 'api/v1/banners/store'), ['title' => 'Open', 'banner_image' => 'a.jpg', 'button_link' => '/shop', 'start_date' => '', 'end_date' => '', 'display_order' => ''])->assertCreated();

        tenancy()->runAs($shop, function () {
            $this->assertSame('', Banner::where('title', 'Sale')->value('description'));
            $order = Order::create(['customer_name' => 'A', 'delivery_address' => '<p>House 1</p><p>Road 2</p>', 'special_notes' => '<p><br></p>']);
            $this->assertSame(["House 1\nRoad 2", ''], [$order->fresh()->delivery_address, (string) $order->fresh()->special_notes]);
        });
    }

    public function test_button_links_offer_the_pages_of_this_shop_only(): void
    {
        $shop  = $this->makeTenant('ln-a', 'active', 'pro');
        $other = $this->makeTenant('ln-b', 'active', 'pro');
        $this->makeOwner($shop);
        $page = fn ($title) => \Modules\Management\WebsiteManagement\CustomPage\Database\Models\Model::create(['page_title' => $title, 'description' => 'x']);
        tenancy()->runAs($shop, fn () => $page('Return policy'));
        tenancy()->runAs($other, fn () => $page('Secret'));

        $this->getJson($this->shopUrl($shop, 'api/v1/hero-sections/link-targets'))->assertUnauthorized();
        $links = $this->withToken($this->loginToken($shop))->getJson($this->shopUrl($shop, 'api/v1/hero-sections/link-targets'))->assertOk()->json('data');
        $this->assertContains(['label' => 'Page: Return policy', 'value' => '/page/return-policy'], $links);
        $this->assertStringNotContainsString('Secret', json_encode($links));
    }

    public function test_the_stars_of_the_forms_follow_the_validation_rules(): void
    {
        $shop = $this->makeTenant('rq-a', 'active', 'pro');
        $this->makeOwner($shop);
        $this->getJson($this->shopUrl($shop, 'api/v1/required-fields'))->assertUnauthorized();

        $must = $this->withToken($this->loginToken($shop))->getJson($this->shopUrl($shop, 'api/v1/required-fields'))->assertOk()->json('data');
        $this->assertSame(['name', 'regular_price'], $must['products']);
        $this->assertSame(['heading'], $must['promotional-banners']);
        $this->assertArrayNotHasKey('hero-sections', $must);
    }
}
