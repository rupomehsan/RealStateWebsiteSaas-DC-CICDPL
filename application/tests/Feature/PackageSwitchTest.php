<?php

namespace Tests\Feature;

use App\Support\CurrentPackage;
use Tests\TestCase;

/**
 * Packages (config/packages.php): which modules each package opens, how the
 * current package is chosen. The API side is in Saas/PackageLockTest.
 *
 * No database.
 */
class PackageSwitchTest extends TestCase
{
    private function previewAs(?string $package, string $env = 'local', bool $switcher = true): void
    {
        $this->app['env'] = $env;
        config(['packages.switcher' => $switcher, 'packages.default' => 'pro']);

        if ($package !== null) {
            request()->headers->set(CurrentPackage::PREVIEW_HEADER, $package);
        } else {
            request()->headers->remove(CurrentPackage::PREVIEW_HEADER);
        }
    }

    public function test_module_key_comes_from_the_permission_slug(): void
    {
        $this->assertSame('blog-category', CurrentPackage::moduleOf('blog-category-view'));
        $this->assertSame('f-a-q', CurrentPackage::moduleOf('f-a-q-edit'));
        $this->assertSame('role', CurrentPackage::moduleOf('role-permission-manage'));
        $this->assertSame('blog', CurrentPackage::moduleOf('blog-publish'));
    }

    public function test_basic_opens_common_modules_and_landing_sections_only(): void
    {
        foreach (['dashboard-view', 'user-view', 'role-permission-manage', 'property-edit', 'inquiry-view', 'benefit-card-view'] as $slug) {
            $this->assertTrue(CurrentPackage::allows($slug, 'basic'), "basic should allow $slug");
        }
        foreach (['blog-view', 'blog-category-view', 'project-view', 'agent-view', 'order-view', 'product-view'] as $slug) {
            $this->assertFalse(CurrentPackage::allows($slug, 'basic'), "basic should block $slug");
        }
    }

    public function test_medium_adds_projects_and_agents_and_the_shop_is_closed_everywhere(): void
    {
        foreach (['project-view', 'agent-create', 'custom-page-view'] as $slug) {
            $this->assertTrue(CurrentPackage::allows($slug, 'medium'), $slug);
        }
        $this->assertFalse(CurrentPackage::allows('blog-view', 'medium'));
        $this->assertTrue(CurrentPackage::allows('blog-view', 'pro'));
        foreach (['order-view', 'product-view', 'pos-view', 'promo-code-view', 'delivery-area-view'] as $closed) {
            foreach (['basic', 'medium', 'pro'] as $package) {
                $this->assertFalse(CurrentPackage::allows($closed, $package), "$closed in $package");
            }
        }
    }

    public function test_professional_opens_every_module_except_landing_sections(): void
    {
        $this->assertTrue(CurrentPackage::allows('blog-view', 'pro'));
        $this->assertTrue(CurrentPackage::allows('some-future-module-view', 'pro'));   // new modules: Professional only
        $this->assertFalse(CurrentPackage::allows('some-future-module-view', 'basic'));
        $this->assertFalse(CurrentPackage::allows('combo-price-view', 'pro'));
        foreach (['sim-view', 'storage-type-view', 'device-condition-view', 'mlm-commission-view', 'mlm-withdrawal-request-view', 'commission-rate-view'] as $parked) {
            $this->assertFalse(CurrentPackage::allows($parked, 'pro'), "$parked is not offered for now");
        }
    }

    public function test_every_starter_seeder_declares_its_model(): void
    {
        // PackageContent reads it to see whether a table is still empty or its sample was edited
        foreach (array_keys(config('packages.packages')) as $package) {
            foreach (array_merge(config("tenancy.provision_seeders.$package"), config("tenancy.sample_seeders.$package")) as $seeder) {
                $this->assertTrue(property_exists($seeder, 'model') && class_exists($seeder::$model), $seeder);
            }
        }
    }

    public function test_header_select_decides_the_package_in_local_development(): void
    {
        $this->previewAs('basic');
        $this->assertSame('basic', CurrentPackage::key());
        $this->assertTrue(CurrentPackage::forFrontend()['switcher']);

        $this->previewAs('not-a-package');
        $this->assertSame('pro', CurrentPackage::key());
    }

    public function test_preview_header_is_ignored_outside_local_or_when_switcher_is_off(): void
    {
        $this->previewAs('basic', 'production');
        $this->assertSame('pro', CurrentPackage::key());
        $this->assertFalse(CurrentPackage::forFrontend()['switcher']);

        $this->previewAs('basic', 'local', false);
        $this->assertSame('pro', CurrentPackage::key());
    }
}
