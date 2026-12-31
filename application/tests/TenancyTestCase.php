<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Modules\Management\SaaSManagement\Plan\Database\Models\Model as Plan;
use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;
use Modules\Management\UserManagement\Role\Database\Models\Model as Role;
use Modules\Management\UserManagement\User\Database\Models\Model as User;

/**
 * Base class for SaaS tests.
 *
 * - Migrates the _test database once (all module paths) if it is empty.
 * - Wraps every test in a transaction (rolled back afterwards).
 * - Helpers to create shops, users and to call a shop's host.
 */
abstract class TenancyTestCase extends TestCase
{
    use DatabaseTransactions;

    private static bool $schemaReady = false;

    /**
     * Tests of the online shop this project was copied from. Its code is still here but every package
     * keeps it closed (config/packages.php), so these are skipped. EstateTest covers what replaced it.
     */
    private const CLOSED_SHOP_TESTS = [
        'AdminBellTest' => ['test_an_order_rings_only_in_its_own_shop'],
        'BackupTest' => ['test_demo_products_are_made_and_only_they_are_removed'],
        'BooksTest' => ['test_buying_goods_and_paying_suppliers', 'test_costs_transfers_and_reports', 'test_nothing_is_written_before_the_books_are_opened', 'test_returns_whole_part_damaged_and_money_only', 'test_shops_and_staff_are_kept_apart', 'test_the_counter_dues_and_the_drawer', 'test_the_opening_day', 'test_website_orders_and_the_courier'],
        'CourierTest' => ['test_keys_are_checked_kept_secret_and_an_order_is_booked_once', 'test_the_shop_can_deliver_itself_and_a_bad_phone_is_refused'],
        'CrmTest' => ['test_a_message_from_the_website', 'test_calls_plan_themselves_once_and_only_for_fresh_things', 'test_groups_calls_and_the_reminder', 'test_orders_from_before_are_added_and_long_unseen_customers_are_marked', 'test_orders_make_one_customer_per_phone_number', 'test_rules_and_texts_belong_to_one_shop', 'test_shops_packages_and_roles_are_kept_apart', 'test_sizes_and_what_the_buyer_did_before'],
        'CustomPageTest' => ['test_about_and_policies_are_one_page_each_and_a_category_can_be_featured', 'test_faq_and_custom_pages_open_in_their_own_shop_only', 'test_the_menus_of_website_management_have_pages_and_banners'],
        'CustomerAccountTest' => ['test_a_buyer_sees_only_their_own_orders', 'test_a_customer_can_sign_up_and_phone_is_unique_per_shop_only', 'test_account_pages_need_login_and_exist_only_on_pro_shops', 'test_anyone_with_the_order_number_can_track_it_but_sees_no_private_details', 'test_blocking_a_customer_in_the_admin_blocks_their_login', 'test_cancelling_and_the_status_history', 'test_forgot_password_sends_a_single_use_link_to_the_account_email', 'test_login_works_with_phone_or_email_and_never_across_shops', 'test_orders_of_a_guest_a_signed_in_buyer_and_a_new_account', 'test_profile_and_password_changes', 'test_the_admin_customers_list_follows_the_orders', 'test_wishlist_is_per_customer_and_per_shop'],
        'DashboardTest' => ['test_books_and_older_orders_together', 'test_orders_income_and_profit_without_open_books', 'test_small_packages_and_other_shops', 'test_staff_only_get_what_their_role_opens'],
        'EditorTextTest' => ['test_an_empty_box_is_saved_as_empty'],
        'MarketingTest' => ['test_feed_links_to_the_page_of_the_product', 'test_promo_for_a_category_and_for_some_days', 'test_promo_limits_are_kept', 'test_unfinished_orders_can_be_followed_up'],
        'PackageLockTest' => ['test_attributes_are_open_in_medium_and_closed_in_basic'],
        'PlaceOrderPriceTest' => ['test_promo_codes_of_another_shop_do_not_apply', 'test_promo_discount_is_recalculated_and_invalid_codes_give_nothing'],
        'PlanLimitsTest' => ['test_no_plan_limits_products_users_or_orders'],
        'PosTest' => ['test_a_day_at_the_counter', 'test_only_professional_and_only_with_permission_and_only_the_own_shop'],
        'ProCheckoutAndProductFieldsTest' => ['test_every_product_field_of_the_pro_form_is_saved_and_returned', 'test_the_checkout_page_gets_the_places_of_its_own_shop'],
        'ProductCrudApiTest' => ['test_a_basic_shop_manages_several_products', 'test_owner_can_create_edit_delete_and_restore_products', 'test_owner_cannot_touch_another_shops_product_or_category'],
        'ProfitPlanTest' => ['test_a_shop_keeps_its_own_plan', 'test_goods_come_from_the_shop_by_category'],
        'RolesAndUsersTest' => ['test_medium_offers_the_website_pages_of_its_menu_one_by_one', 'test_owner_is_hidden_and_a_role_and_user_can_be_made', 'test_professional_groups_products_page_by_page', 'test_promo_codes_are_only_in_professional'],
        'SampleContentTest' => ['test_refresh_keeps_sub_categories_under_their_parent', 'test_refresh_replaces_only_content_nobody_edited_and_keeps_ids', 'test_the_basic_sample_has_a_video_and_files_that_exist'],
        'SecurityTest' => ['test_a_script_cannot_be_uploaded_as_a_picture'],
        'ShopCacheTest' => ['test_a_change_shows_at_once_and_only_in_its_own_shop', 'test_a_page_is_served_from_the_cache_and_shops_never_share_it', 'test_admin_lookup_lists_are_cached_but_permissions_still_apply_and_changes_show_at_once', 'test_admin_tables_with_search_and_paging_are_cached_and_never_stale', 'test_an_admin_api_write_drops_the_cache_too', 'test_free_text_search_and_price_ranges_are_not_cached', 'test_one_visitors_account_is_never_part_of_a_cached_page', 'test_stock_changes_show_at_once_and_an_order_drops_the_cache'],
        'StockTest' => ['test_buying_counting_and_profit', 'test_other_packages_and_other_shops_are_not_touched', 'test_sizes_have_their_own_stock_and_price', 'test_the_form_changes_only_what_was_edited'],
        'StorefrontLanguageTest' => ['test_an_unknown_language_falls_back_to_english', 'test_messages_are_english_unless_the_visitor_or_the_shop_chose_bangla', 'test_the_shop_can_choose_which_language_visitors_see_first'],
        'StorefrontThemeTest' => ['test_a_new_business_shop_starts_with_a_working_hero_slider', 'test_a_setting_that_exists_twice_still_reaches_the_storefront', 'test_a_visitor_review_is_saved_unpublished_and_never_shown_before_approval', 'test_category_page_includes_sub_categories_and_filters_by_the_real_price', 'test_each_package_has_its_own_home_page', 'test_product_pages_only_show_the_shops_own_active_products'],
    ];

    protected function setUp(): void
    {
        if (in_array($this->name(), self::CLOSED_SHOP_TESTS[class_basename(static::class)] ?? [], true)) {
            $this->markTestSkipped('The online shop is closed in the real estate version.');
        }

        parent::setUp();
    }

    protected function setUpTraits()
    {
        // Must run before DatabaseTransactions opens its transaction (DDL auto-commits in MySQL)
        $this->ensureSchema();

        return parent::setUpTraits();
    }

    private function ensureSchema(): void
    {
        if (self::$schemaReady) {
            return;
        }

        if (!Schema::hasTable('migrations')) {
            Artisan::call('migrate:fresh', ['--force' => true]);
        }
        // Always apply pending migrations (only new ones run), same order as `npm run reload`
        Artisan::call('migrate', ['--force' => true]);
        foreach (['Modules/Management/*/Migrations', 'Modules/Management/*/*/Migrations', 'Modules/Management/*/*/*/Migrations'] as $path) {
            Artisan::call('migrate', ['--force' => true, '--path' => $path]);
        }
        Artisan::call('db:seed', ['--class' => \Modules\Management\UserManagement\Role\Database\Seeders\PermissionSeeder::class, '--force' => true]);

        if (!DB::table('oauth_personal_access_clients')->exists()) {
            Artisan::call('passport:client', ['--personal' => true, '--name' => 'Test Personal Client', '--no-interaction' => true]);
        }

        // updateOrCreate: always run, so plan changes in the seeder reach the test DB
        Artisan::call('db:seed', ['--class' => \Modules\Management\SaaSManagement\Plan\Database\Seeders\Seeder::class, '--force' => true]);

        self::$schemaReady = true;
    }

    protected function tearDown(): void
    {
        tenancy()->forgetCurrent();

        parent::tearDown();
    }

    /** A shop reachable at http://{slug}.localhost */
    protected function makeTenant(string $slug, string $status = 'active', string $plan = 'pro'): Tenant
    {
        $tenant = Tenant::create([
            'name'    => ucfirst($slug) . ' Shop',
            'slug'    => $slug,
            'status'  => $status,
            'plan_id' => Plan::where('slug', $plan)->value('id'),
        ]);

        $tenant->domains()->create([
            'domain'      => $slug . '.' . config('tenancy.base_domain'),
            'is_primary'  => true,
            'verified_at' => now(),
        ]);

        return $tenant;
    }

    /** Turn a plan feature off (e.g. custom_domain), to test a plan that lacks it. */
    protected function closeFeature(string $planSlug, string $feature): void
    {
        $plan = Plan::where('slug', $planSlug)->firstOrFail();
        $plan->update(['limits' => array_merge($plan->limits ?? [], [$feature => false])]);
    }

    /** Owner (serial_no 1) of the given shop. */
    protected function makeOwner(Tenant $tenant, string $email = 'owner@shop.test', string $password = 'secret-123'): User
    {
        $owner = tenancy()->runAs($tenant, function () use ($email, $password) {
            $role = Role::create(['name' => 'Owner', 'serial_no' => 1]);

            return User::create([
                'name'     => 'Owner',
                'email'    => $email,
                'password' => Hash::make($password),
                'role_id'  => $role->id,
                'status'   => 'active',
            ]);
        });

        if (!$tenant->owner_user_id) {
            $tenant->update(['owner_user_id' => $owner->id]);
        }

        return $owner;
    }

    /**
     * Laravel keeps the resolved user on the auth guards for the lifetime of
     * the app instance. Production builds a fresh app per request; tests that
     * make several requests must reset them to behave like separate requests.
     */
    protected function freshAuth(): static
    {
        $this->app['auth']->forgetGuards();

        return $this;
    }

    /** A subscription for the shop (central row). */
    protected function makeSubscription(Tenant $tenant, string $status = 'active', $periodEnd = null, ?string $plan = null, string $cycle = 'monthly'): \Modules\Management\SaaSManagement\Subscription\Database\Models\Model
    {
        $planId = $plan ? Plan::where('slug', $plan)->value('id') : $tenant->plan_id;

        return \Modules\Management\SaaSManagement\Subscription\Database\Models\Model::create([
            'tenant_id'            => $tenant->id,
            'plan_id'              => $planId,
            'billing_cycle'        => $cycle,
            'status'               => $status,
            'current_period_start' => now()->subMonth(),
            'current_period_end'   => $periodEnd ?? now()->addDays(20),
        ]);
    }

    /** A logged-in-able user with a role that has exactly these permission slugs. */
    protected function makeStaff(Tenant $tenant, array $permissions = [], string $email = 'staff@shop.test', string $password = 'secret-123'): User
    {
        return tenancy()->runAs($tenant, function () use ($permissions, $email, $password) {
            $role = Role::create(['name' => 'Staff ' . uniqid(), 'serial_no' => 3]);
            if ($permissions) {
                $role->permissions()->sync(\Modules\Management\UserManagement\Role\Database\Models\Permission::whereIn('slug', $permissions)->pluck('id'));
            }

            return User::create(['name' => 'Staff', 'email' => $email, 'password' => Hash::make($password),
                'role_id' => $role->id, 'status' => 'active']);
        });
    }

    /** Sanctum token of a fresh platform admin (main domain). */
    protected function platformToken(string $email = 'boss@platform.test'): string
    {
        \Modules\Management\SaaSManagement\PlatformAdmin\Database\Models\Model::firstOrCreate(
            ['email' => $email], ['name' => 'Boss', 'password' => 'platform-123']
        );

        return $this->postJson($this->centralUrl('api/platform/login'), ['email' => $email, 'password' => 'platform-123'])
            ->assertOk()->json('data.access_token');
    }

    protected function platformUrl(string $path): string
    {
        return $this->centralUrl('api/platform/' . ltrim($path, '/'));
    }

    /** Absolute URL on a shop's host. */
    protected function shopUrl(Tenant|string $tenant, string $path = '/'): string
    {
        $slug = $tenant instanceof Tenant ? $tenant->slug : $tenant;

        return 'http://' . $slug . '.' . config('tenancy.base_domain') . '/' . ltrim($path, '/');
    }

    protected function centralUrl(string $path = '/', string $sub = ''): string
    {
        return 'http://' . ($sub ? $sub . '.' : '') . config('tenancy.base_domain') . '/' . ltrim($path, '/');
    }

    /** Log a shop user in through the real API and return the Passport token. */
    protected function loginToken(Tenant $tenant, string $email = 'owner@shop.test', string $password = 'secret-123'): string
    {
        $response = $this->postJson($this->shopUrl($tenant, 'api/v1/login'), compact('email', 'password'));
        $response->assertOk();

        return $response->json('data.access_token');
    }
}
