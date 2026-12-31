<?php

namespace Tests\Feature\Saas;

use Modules\Management\UserManagement\Role\Database\Models\Model as Role;
use Modules\Management\UserManagement\Role\Database\Models\Permission;
use Tests\TenancyTestCase;

/** The owner is not one of the shop's users, and a role offers only what the package has. */
class RolesAndUsersTest extends TenancyTestCase
{
    public function test_owner_is_hidden_and_a_role_and_user_can_be_made(): void
    {
        $shop  = $this->makeTenant('roles-a', 'active', 'basic');
        $owner = $this->makeOwner($shop);
        $token = $this->loginToken($shop);
        $api   = fn (string $method, string $path, array $data = []) => $this->freshAuth()->withToken($token)->json($method, $this->shopUrl($shop, "api/v1/$path"), $data);

        $this->assertSame([], $api('GET', 'users')->assertOk()->json('data.data'));
        $this->assertSame([], $api('GET', 'roles')->assertOk()->json('data.data'));
        $this->assertSame(0, $api('GET', 'users')->json('data.active_data_count'));

        $rows = $api('GET', 'permissions')->assertOk()->json('data');
        $this->assertSame(['Dashboard', 'Website content', 'Orders', 'Products', 'Customers', 'Reviews', 'Delivery areas', 'User Management', 'Settings', 'Billing & plan'], array_values(array_unique(array_column($rows, 'group'))));
        $this->assertContains('View Order Details', array_column($rows, 'name'), 'every permission can be ticked on its own');

        $orderView = Permission::where('slug', 'order-view')->value('id');
        $blogView  = Permission::where('slug', 'blog-view')->value('id');
        $role = $api('POST', 'roles/store', ['name' => 'Orders', 'serial_no' => 1, 'permissions' => json_encode([$orderView, $blogView])])->assertCreated()->json('data');
        tenancy()->runAs($shop, function () use ($role, $orderView) {
            $saved = Role::find($role['id']);
            $this->assertNull($saved->serial_no, 'nobody can make a second owner role');
            $this->assertSame([$orderView], $saved->permissions()->pluck('permissions.id')->all());
        });

        $user = ['name' => 'Karim', 'email' => 'karim@shop.test', 'password' => 'secret-123'];
        $api('POST', 'users/store', $user + ['role_id' => $owner->role_id])->assertStatus(422);
        $slug = $api('POST', 'users/store', $user + ['role_id' => $role['id']])->assertCreated()->json('data.slug');
        $api('POST', "users/update/$slug", ['name' => 'Karim 2', 'email' => 'karim@shop.test', 'password' => '', 'role_id' => $role['id']])->assertCreated();
        $this->assertSame(['Karim 2'], array_column($api('GET', 'users')->json('data.data'), 'name'));

        // the old password still works, and this user sees orders only
        $staff = $this->loginToken($shop, 'karim@shop.test');
        $this->freshAuth()->withToken($staff)->getJson($this->shopUrl($shop, 'api/v1/orders'))->assertOk();
        $this->freshAuth()->withToken($staff)->getJson($this->shopUrl($shop, 'api/v1/users'))->assertStatus(403);

        // the owner cannot be touched from the Users page
        $api('POST', 'users/bulk-action', ['action' => 'destroy', 'ids' => [$owner->id]]);
        $api('POST', 'users/soft-delete', ['slug' => $owner->fresh()->slug])->assertStatus(404);
        $this->assertDatabaseHas('users', ['id' => $owner->id, 'deleted_at' => null]);
    }

    public function test_medium_offers_the_website_pages_of_its_menu_one_by_one(): void
    {
        $shop = $this->makeTenant('roles-m', 'active', 'medium');
        $this->makeOwner($shop);
        $token = $this->loginToken($shop);
        $api   = fn (string $method, string $path, array $data = []) => $this->freshAuth()->withToken($token)->json($method, $this->shopUrl($shop, "api/v1/$path"), $data);

        $rows = collect($api('GET', 'permissions')->assertOk()->json('data'))->groupBy('group');
        $this->assertSame(['Dashboard', 'Hero section', 'How it works', 'FAQ', 'Orders', 'Products', 'Customers', 'Reviews', 'Delivery areas', 'User Management', 'Settings', 'Billing & plan'], $rows->keys()->all());

        // someone who may only look after the FAQ
        $role = $api('POST', 'roles/store', ['name' => 'FAQ', 'permissions' => json_encode([$rows['FAQ']->firstWhere('slug', 'f-a-q-view')['id']])])->assertCreated()->json('data');
        $api('POST', 'users/store', ['name' => 'Rina', 'email' => 'rina@shop.test', 'password' => 'secret-123', 'role_id' => $role['id']])->assertCreated();
        $staff = $this->loginToken($shop, 'rina@shop.test');
        $this->freshAuth()->withToken($staff)->getJson($this->shopUrl($shop, 'api/v1/f-a-qs'))->assertOk();
        $this->freshAuth()->withToken($staff)->getJson($this->shopUrl($shop, 'api/v1/how-it-works-steps'))->assertStatus(403);
    }

    public function test_professional_groups_products_page_by_page(): void
    {
        $shop = $this->makeTenant('roles-p', 'active', 'pro');
        $rows = collect(tenancy()->runAs($shop, fn () => \App\Support\RoleAreas::rows()));

        $pages = $rows->where('group', 'Product Management')->pluck('module')->unique()->values();
        $this->assertSame(['product', 'product-category', 'attribute'], $pages->take(3)->all());
        $this->assertNotContains('product-stock', $pages->all());
        $this->assertSame(['product-stock', 'product-purchase-order', 'product-supplier', 'supplier-source-type'],
            $rows->where('group', 'Inventory Management')->pluck('module')->unique()->values()->all());
        $this->assertSame(['hero-section', 'banner', 'promotional-banner', 'side-banner', 'testimonial', 'f-a-q', 'about-page', 'outlet', 'terms-and-policy', 'video-gallery', 'custom-page'],
            $rows->where('group', 'Website Management')->pluck('module')->unique()->values()->all());
        $this->assertEmpty($rows->whereIn('module', ['benefit-card', 'how-it-works-step', 'sim', 'storage-type', 'device-condition']));
    }

    public function test_promo_codes_are_only_in_professional(): void
    {
        foreach (['basic' => 403, 'medium' => 403, 'pro' => 200] as $plan => $code) {
            $shop = $this->makeTenant("promo-$plan", 'active', $plan);
            $this->makeOwner($shop, "o-$plan@shop.test");
            $token = $this->loginToken($shop, "o-$plan@shop.test");
            $this->freshAuth()->withToken($token)->getJson($this->shopUrl($shop, 'api/v1/promo-codes'))->assertStatus($code);
        }
    }
}
