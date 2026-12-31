<?php

namespace Tests\Feature\Saas;

use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;
use Tests\TenancyTestCase;

/** The platform's marketing homepage (central domain). */
class MarketingHomeTest extends TenancyTestCase
{
    public function test_homepage_shows_features_live_prices_and_signup(): void
    {
        $res = $this->get($this->centralUrl('/'))->assertOk();

        $res->assertSee('Features')->assertSee('Simple, clear pricing')
            ->assertSee('/signup?plan=medium', false)              // plan buttons
            ->assertSee('৳999')                                     // Medium price from the plans table
            ->assertSee('<meta name="description"', false)
            ->assertDontSee('demo-medium.localhost', false);         // no demo shop yet
    }

    public function test_demo_link_appears_when_a_demo_shop_exists(): void
    {
        Tenant::factory()->create(['slug' => 'demo-medium', 'status' => 'trialing']);

        $this->get($this->centralUrl('/'))->assertOk()->assertSee('demo-medium.localhost', false);
    }

    public function test_shop_domains_still_serve_the_shop_not_the_marketing_page(): void
    {
        $this->withoutVite();
        $shop = Tenant::factory()->create(['slug' => 'mk-shop']);

        $this->get($this->shopUrl($shop, '/'))->assertOk()->assertDontSee('Simple, clear pricing');
    }
}
