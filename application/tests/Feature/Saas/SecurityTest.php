<?php

namespace Tests\Feature\Saas;

use App\Support\Alert;
use App\Support\PlatformSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Modules\Mail\SaasNoticeMail;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Tests\TenancyTestCase;

/** What the security check of the first version found, so it cannot come back. */
class SecurityTest extends TenancyTestCase
{
    public function test_a_script_cannot_be_uploaded_as_a_picture(): void
    {
        $a     = $this->makeTenant('sec-up');
        $this->makeOwner($a);
        $token = $this->loginToken($a);
        $url   = $this->shopUrl($a, 'api/v1/product-categories/store');

        try {
            foreach (['x.php' => '<?php echo 1;', 'x.png' => '<?php echo 1;', 'x.svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>', 'x.html' => '<html><script>1</script></html>'] as $name => $body) {
                // a real file: Laravel's fake one tells its type from its name
                file_put_contents($tmp = tempnam(sys_get_temp_dir(), 'up'), $body);
                $this->withToken($token)->post($url, ['category_name' => 'Bad', 'category_image' => new UploadedFile($tmp, $name, 'image/png', null, true)], ['Accept' => 'application/json'])
                    ->assertStatus(422);
            }
            $this->assertDirectoryDoesNotExist(public_path("uploads/tenants/{$a->id}"));

            // a real picture with a script's name is saved as the picture it is
            $png  = UploadedFile::fake()->image('a.png', 20, 20);
            $path = $this->withToken($token)->post($url, ['category_name' => 'Good', 'category_image' => new UploadedFile($png->getRealPath(), 'shell.php', 'text/x-php', null, true)], ['Accept' => 'application/json'])
                ->assertSuccessful()->json('data.category_image');
            $this->assertStringEndsWith('.png', $path);
            $this->assertFileExists(public_path($path));
        } finally {
            File::deleteDirectory(public_path("uploads/tenants/{$a->id}"));
        }
    }

    public function test_visitors_do_not_see_buying_prices_or_hidden_products(): void
    {
        $a = $this->makeTenant('sec-list');
        $this->makeOwner($a);
        tenancy()->runAs($a, function () {
            Product::create(['name' => 'Shown', 'regular_price' => 500, 'last_purchase_price' => 321, 'avg_cost_price' => 322, 'status' => 'active']);
            Product::create(['name' => 'Hidden', 'regular_price' => 500, 'status' => 'inactive']);
        });

        foreach (['products?limit=5', 'products?status=inactive', 'products?fields[]=last_purchase_price&fields[]=id', 'products?sort_by_col=last_purchase_price&get_all=1', 'products?sort_type=foo&limit=9999999'] as $path) {
            $body = $this->getJson($this->shopUrl($a, "api/v1/$path"))->assertOk()->assertSee('Shown')->assertDontSee('Hidden')->getContent();
            $this->assertStringNotContainsString('last_purchase_price', $body, $path);
            $this->assertStringNotContainsString('avg_cost_price', $body, $path);
        }

        $token = $this->loginToken($a);
        $this->withToken($token)->getJson($this->shopUrl($a, 'api/v1/products?limit=5'))->assertOk()->assertJsonFragment(['last_purchase_price' => tenancy()->runAs($a, fn () => Product::where('name', 'Shown')->first()->last_purchase_price)]);
        $this->withToken($token)->getJson($this->shopUrl($a, 'api/v1/products?status=inactive'))->assertOk()->assertSee('Hidden');
    }

    public function test_a_login_ends_with_a_new_password_or_a_closed_account_and_after_30_days(): void
    {
        $a     = $this->makeTenant('sec-token');
        $this->makeOwner($a);
        $staff = $this->makeStaff($a, ['product-view', 'product-details']);
        $token = $this->loginToken($a, 'staff@shop.test');
        $row   = fn () => DB::table('oauth_access_tokens')->where('user_id', $staff->id)->latest('created_at')->first();
        $this->assertEqualsWithDelta(30, now()->floatDiffInDays($row()->expires_at), 0.1);

        // changing it yourself: this login stays, another one ends
        tenancy()->runAs($a, fn () => $staff->createToken('accessToken'));
        $this->freshAuth()->withToken($token)->postJson($this->shopUrl($a, 'api/v1/user-change-password'), ['current_password' => 'secret-123', 'new_password' => 'secret-456', 'confirm_new_password' => 'secret-456'])->assertSuccessful();
        $this->assertSame(1, DB::table('oauth_access_tokens')->where('user_id', $staff->id)->where('revoked', 0)->count());

        $this->freshAuth();   // somebody else closes the account
        tenancy()->runAs($a, fn () => $staff->fresh()->update(['status' => 'inactive']));
        $this->assertSame(0, DB::table('oauth_access_tokens')->where('user_id', $staff->id)->where('revoked', 0)->count());
    }

    public function test_old_test_and_picture_delete_addresses_are_gone(): void
    {
        $a = $this->makeTenant('sec-gone');
        $this->makeOwner($a);
        $this->getJson($this->shopUrl($a, 'api/test'))->assertNotFound();
        $this->getJson($this->shopUrl($a, 'api/test-something-here'))->assertNotFound();
        $this->withToken($this->loginToken($a))->postJson($this->shopUrl($a, 'api/v1/users/products/image-delete/x'), ['field' => 'image'])->assertNotFound();
    }

    public function test_promo_codes_cannot_be_guessed_without_end(): void
    {
        $a = $this->makeTenant('sec-promo');
        for ($i = 0; $i < 20; $i++) {
            $this->postJson($this->shopUrl($a, 'api/v1/public/apply-promo'), ['code' => "X$i"]);
        }
        $this->postJson($this->shopUrl($a, 'api/v1/public/apply-promo'), ['code' => 'Y'])->assertStatus(429);
    }

    public function test_platform_login_code(): void
    {
        Mail::fake();
        $token = $this->platformToken();
        $code  = function (): string {
            $mail = Mail::sent(SaasNoticeMail::class)->last();

            return substr($mail->body, 0, 6);
        };

        // on only with a code that arrived
        $this->withToken($token)->putJson($this->platformUrl('settings/security'), ['login_code' => true])->assertOk()->assertJsonPath('data.code_sent', true);
        $this->assertFalse((bool) (PlatformSettings::get('security')['login_code'] ?? false));
        $this->putJson($this->platformUrl('settings/security'), ['login_code' => true, 'code' => '000000'])->assertStatus(422);
        $this->putJson($this->platformUrl('settings/security'), ['login_code' => true, 'code' => $code()])->assertOk();

        $login = ['email' => 'boss@platform.test', 'password' => 'platform-123'];
        $this->freshAuth()->withToken('');
        $this->postJson($this->platformUrl('login'), $login)->assertOk()->assertJsonPath('data.code_sent', true)->assertJsonMissingPath('data.access_token');
        $right = $code();
        $this->postJson($this->platformUrl('login'), $login + ['code' => '000000'])->assertStatus(422);
        $this->postJson($this->platformUrl('login'), $login + ['code' => $right])->assertOk()->assertJsonStructure(['data' => ['access_token']]);
        $this->postJson($this->platformUrl('login'), $login + ['code' => $right])->assertStatus(422);   // one use
    }

    public function test_the_same_error_is_mailed_once_an_hour(): void
    {
        Mail::fake();
        config(['tenancy.alert_email' => 'ops@platform.test']);
        $this->assertTrue(Alert::send('Broken', 'text'));
        $this->assertFalse(Alert::send('Broken', 'text'));
        Mail::assertSentCount(1);
    }

    public function test_database_errors_are_not_shown(): void
    {
        $answer = messageResponse('SQLSTATE[42S22]: Unknown column secret_table', [], 500, 'server_error');
        $this->assertStringNotContainsString('secret_table', $answer->getContent());
    }
}
