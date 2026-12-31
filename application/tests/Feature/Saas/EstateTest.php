<?php

namespace Tests\Feature\Saas;

use App\Support\AdminBell;
use Illuminate\Support\Facades\DB;
use Modules\Management\EstateManagement\Agent\Database\Models\Model as Agent;
use Modules\Management\EstateManagement\Inquiry\Database\Models\Model as Inquiry;
use Modules\Management\EstateManagement\Project\Database\Models\Model as Project;
use Modules\Management\EstateManagement\Property\Database\Models\Model as Property;
use Modules\Management\EstateManagement\PropertyType\Database\Models\Model as PropertyType;
use Tests\TenancyTestCase;

/** A company's properties, projects, agents and inquiries: its own website, its own package, nobody else's data. */
class EstateTest extends TenancyTestCase
{
    private function property($tenant, array $data = []): Property
    {
        return tenancy()->runAs($tenant, fn () => Property::create($data + ['title' => 'Lake flat', 'purpose' => 'sale', 'availability' => 'available', 'price' => 5000000, 'location' => 'Uttara', 'status' => 'active'])->fresh());
    }

    private function ownerToken($tenant): string
    {
        $this->makeOwner($tenant);

        return $this->loginToken($tenant);
    }

    public function test_website_shows_only_its_own_active_properties(): void
    {
        [$a, $b] = [$this->makeTenant('estate-a'), $this->makeTenant('estate-b')];
        $own    = $this->property($a);
        $other  = $this->property($b, ['title' => 'Other flat']);
        $hidden = $this->property($a, ['title' => 'Hidden flat', 'status' => 'inactive']);

        $this->get("http://estate-a.localhost/properties/{$own->slug}")->assertOk()->assertSee('Lake flat');
        $this->get("http://estate-a.localhost/properties/{$other->slug}")->assertNotFound();
        $this->get("http://estate-a.localhost/properties/{$hidden->slug}")->assertNotFound();
        $this->get('http://estate-a.localhost/properties')->assertOk()->assertSee('Lake flat')->assertDontSee('Other flat')->assertDontSee('Hidden flat');
    }

    public function test_search_filters_by_purpose_price_and_bedrooms(): void
    {
        $a = $this->makeTenant('estate-a');
        $this->property($a, ['title' => 'Cheap flat', 'price' => 1000000, 'bedrooms' => 2]);
        $this->property($a, ['title' => 'Large flat', 'price' => 9000000, 'bedrooms' => 4]);
        $this->property($a, ['title' => 'Rented home', 'purpose' => 'rent', 'price' => 20000, 'bedrooms' => 3]);

        $this->get('http://estate-a.localhost/properties?purpose=sale&max=2000000')->assertSee('Cheap flat')->assertDontSee('Large flat')->assertDontSee('Rented home');
        $this->get('http://estate-a.localhost/properties?beds=4')->assertSee('Large flat')->assertDontSee('Cheap flat');
        $this->get('http://estate-a.localhost/properties?purpose=rent')->assertSee('Rented home')->assertDontSee('Cheap flat');
        $this->get('http://estate-a.localhost/properties?min[]=x&type[]=y&sort=zzz')->assertSuccessful();
    }

    public function test_pages_of_a_closed_module_are_not_there(): void
    {
        $basic = $this->makeTenant('estate-basic', 'active', 'basic');
        $this->makeTenant('estate-pro');
        foreach (['/projects', '/agents'] as $path) {
            $this->get("http://estate-basic.localhost$path")->assertNotFound();
            $this->get("http://estate-pro.localhost$path")->assertOk();
        }
        foreach (['/shop', '/cart', '/checkout'] as $path) {
            $this->get("http://estate-pro.localhost$path")->assertNotFound();
        }
    }

    public function test_inquiry_is_saved_for_the_right_company_and_rings_the_bell(): void
    {
        [$a, $b] = [$this->makeTenant('estate-a'), $this->makeTenant('estate-b')];
        $own   = $this->property($a);
        $other = $this->property($b);

        $this->post('http://estate-a.localhost/inquiry', ['name' => 'Visitor', 'phone' => '01700000000', 'inquiry_type' => 'visit', 'property' => $own->slug])->assertSessionHasNoErrors();
        $lead = tenancy()->runAs($a, fn () => Inquiry::first());
        $this->assertSame([$own->id, 'new', 'visit'], [(int) $lead->property_id, $lead->lead_stage, $lead->inquiry_type]);
        $this->assertSame(0, tenancy()->runAs($b, fn () => Inquiry::count()));
        $this->assertTrue(DB::table('admin_notifications')->where('type', AdminBell::INQUIRY)->where('target', $lead->slug)->exists());

        // another company's property is never attached
        $this->post('http://estate-a.localhost/inquiry', ['name' => 'Visitor', 'phone' => '01700000000', 'inquiry_type' => 'general', 'property' => $other->slug]);
        $this->assertFalse(tenancy()->runAs($a, fn () => Inquiry::where('property_id', $other->id)->exists()));
    }

    public function test_inquiry_needs_name_and_phone_and_ignores_robots(): void
    {
        $a = $this->makeTenant('estate-a');
        $this->post('http://estate-a.localhost/inquiry', [])->assertSessionHasErrors(['name', 'phone']);
        $this->post('http://estate-a.localhost/inquiry', ['name' => 'Bot', 'phone' => '01700000000', 'inquiry_type' => 'general', 'website' => 'http://spam.test']);
        $this->assertSame(0, tenancy()->runAs($a, fn () => Inquiry::count()));
    }

    public function test_panel_checks_required_fields_and_foreign_relations(): void
    {
        [$a, $b] = [$this->makeTenant('estate-a'), $this->makeTenant('estate-b')];
        $foreign = tenancy()->runAs($b, fn () => PropertyType::create(['name' => 'Flat', 'status' => 'active']));
        $token   = $this->ownerToken($a);
        $api     = 'http://estate-a.localhost/api/v1/properties';

        $this->withToken($token)->postJson("$api/store", ['purpose' => 'sale'])->assertJsonPath('status', 'validation_error');
        $this->withToken($token)->postJson("$api/store", ['title' => 'X', 'property_type_id' => $foreign->id])->assertJsonPath('status', 'validation_error');
        $slug = $this->withToken($token)->postJson("$api/store", ['title' => 'Good flat', 'purpose' => 'sale', 'price' => 100])->json('data.slug');
        $this->withToken($token)->postJson("$api/update/$slug", ['price' => 200])->assertJsonPath('status', 'success');
        $this->assertEquals(200, tenancy()->runAs($a, fn () => Property::where('slug', $slug)->value('price')));
    }

    public function test_dashboard_leaves_out_what_the_package_does_not_have(): void
    {
        $basic = $this->makeTenant('estate-basic', 'active', 'basic');
        $this->property($basic);
        tenancy()->runAs($basic, function () {
            Project::create(['title' => 'P', 'status' => 'active']);
            Agent::create(['name' => 'A', 'status' => 'active']);
        });
        $this->withToken($this->ownerToken($basic))->getJson('http://estate-basic.localhost/api/v1/get-all-dashboard-data')
            ->assertOk()->assertJsonPath('data.properties.sale', 1)->assertJsonMissingPath('data.projects')->assertJsonMissingPath('data.agents');
    }

    public function test_bell_lists_the_inquiry_for_its_own_company_only(): void
    {
        [$a, $b] = [$this->makeTenant('estate-a'), $this->makeTenant('estate-b')];
        [$tokenA, $tokenB] = [$this->ownerToken($a), $this->freshAuth()->ownerToken($b)];
        $this->post('http://estate-a.localhost/inquiry', ['name' => 'Karim', 'phone' => '01700000000', 'inquiry_type' => 'general'])->assertSessionHasNoErrors();

        $item = $this->freshAuth()->withToken($tokenA)->getJson($this->shopUrl($a, 'api/v1/notifications'))->assertOk()->assertJsonPath('data.unread', 1)->json('data.items.0');
        $this->freshAuth()->withToken($tokenA)->getJson($this->shopUrl($a, 'api/v1/inquiries/' . $item['target']))->assertOk()->assertJsonPath('data.name', 'Karim');
        $this->freshAuth()->withToken($tokenB)->getJson($this->shopUrl($b, 'api/v1/notifications'))->assertOk()->assertJsonPath('data.unread', 0);
    }

    public function test_role_for_inquiries_opens_nothing_else(): void
    {
        $a     = $this->makeTenant('estate-a', 'active', 'medium');
        $rows  = collect($this->withToken($this->ownerToken($a))->getJson($this->shopUrl($a, 'api/v1/permissions'))->assertOk()->json('data'));
        $this->assertSame(['Dashboard', 'Real estate', 'Inquiries', 'Website', 'User Management', 'Settings', 'Billing & plan'], $rows->pluck('group')->unique()->values()->all());

        $this->makeStaff($a, ['inquiry-view']);
        $token = $this->freshAuth()->loginToken($a, 'staff@shop.test');
        $this->freshAuth()->withToken($token)->getJson($this->shopUrl($a, 'api/v1/inquiries'))->assertOk();
        $this->freshAuth()->withToken($token)->getJson($this->shopUrl($a, 'api/v1/properties'))->assertForbidden();
        $this->freshAuth()->withToken($token)->postJson($this->shopUrl($a, 'api/v1/inquiries/store'), ['name' => 'x', 'phone' => '1'])->assertForbidden();
    }

    public function test_a_script_cannot_be_uploaded_as_a_picture(): void
    {
        $a     = $this->makeTenant('estate-a');
        $token = $this->ownerToken($a);
        foreach (['x.php' => '<?php echo 1;', 'x.svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>'] as $name => $code) {
            file_put_contents($tmp = tempnam(sys_get_temp_dir(), 'up'), $code);
            $file = new \Illuminate\Http\UploadedFile($tmp, $name, 'image/png', null, true);
            $this->withToken($token)->post($this->shopUrl($a, 'api/v1/properties/store'), ['title' => 'Bad', 'cover_image' => $file], ['Accept' => 'application/json'])->assertStatus(422);
            $this->withToken($token)->post($this->shopUrl($a, 'api/v1/properties/store'), ['title' => 'Bad', 'gallery_present' => 1, 'gallery' => [$file]], ['Accept' => 'application/json'])->assertStatus(422);
        }
        $this->assertSame(0, tenancy()->runAs($a, fn () => Property::count()));
    }

    public function test_a_change_shows_at_once_even_with_the_cache_on(): void
    {
        config(['cache.shop_enabled' => true]);
        $a = $this->makeTenant('estate-a');
        $p = $this->property($a);
        $this->get($this->shopUrl($a, 'properties'))->assertSee('Lake flat');
        tenancy()->runAs($a, fn () => Property::find($p->id)->update(['title' => 'New name']));
        $this->get($this->shopUrl($a, 'properties'))->assertSee('New name')->assertDontSee('Lake flat');
    }

    public function test_a_new_empty_website_opens_every_page(): void
    {
        $a = $this->makeTenant('estate-a');
        foreach (['/', '/properties', '/projects', '/agents', '/blog', '/contact'] as $path) {
            $this->get($this->shopUrl($a, $path))->assertOk();
        }
    }
}
