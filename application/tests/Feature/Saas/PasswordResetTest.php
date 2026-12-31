<?php

namespace Tests\Feature\Saas;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\Mail\OTPSendMail;
use Tests\TenancyTestCase;

/** "Forgot password" on a shop's admin login: only the owner of the mailbox gets in. */
class PasswordResetTest extends TenancyTestCase
{
    private function shop(string $slug): \Closure
    {
        $shop = $this->makeTenant($slug);
        $this->makeOwner($shop);                                   // owner@shop.test / secret-123

        return fn (string $path, array $body) => $this->freshAuth()->postJson($this->shopUrl($shop, "api/v1/$path"), $body + ['email' => 'owner@shop.test']);
    }

    private function mailedCode(): string
    {
        return Mail::sent(OTPSendMail::class)->last()->otp;
    }

    public function test_the_code_from_the_mail_sets_a_new_password_once(): void
    {
        Mail::fake();
        $post = $this->shop('reset-a');

        $answer = $post('send-otp', [])->assertOk()->getContent();
        $code   = $this->mailedCode();
        $this->assertStringNotContainsString($code, $answer, 'the code is only in the mail');
        $this->assertSame(0, DB::table('otp_codes')->where('otp', $code)->count(), 'and not in the database');

        $token = $post('verify-otp', ['code' => $code])->assertOk()->json('data.token');
        $post('verify-otp', ['code' => $code])->assertStatus(400);

        $new = ['password' => 'brand-new-1', 'password_confirmation' => 'brand-new-1'];
        $post('reset-password', $new)->assertStatus(422);
        $post('reset-password', $new + ['token' => str_repeat('x', 64)])->assertStatus(403);
        $post('login', ['password' => 'secret-123'])->assertOk();
        $post('reset-password', $new + ['token' => $token])->assertOk()->assertDontSee('owner@shop.test');
        $post('login', ['password' => 'brand-new-1'])->assertOk();
        $post('reset-password', ['password' => 'again-new-1', 'password_confirmation' => 'again-new-1', 'token' => $token])->assertStatus(403);
    }

    public function test_guessing_and_late_codes_fail(): void
    {
        Mail::fake();
        $post = $this->shop('reset-b');

        $post('send-otp', [])->assertOk();
        $code  = $this->mailedCode();
        $wrong = $code === '111111' ? '222222' : '111111';
        for ($i = 0; $i < 5; $i++) {
            $post('verify-otp', ['code' => $wrong])->assertStatus(400);
        }
        $post('verify-otp', ['code' => $code])->assertStatus(429);

        $post('send-otp', [])->assertOk();
        $this->travel(11)->minutes();
        $post('verify-otp', ['code' => $this->mailedCode()])->assertStatus(400);
    }

    public function test_strangers_learn_and_get_nothing(): void
    {
        Mail::fake();
        $post = $this->shop('reset-c');

        $post('send-otp', ['email' => 'nobody@shop.test'])->assertOk();
        Mail::assertNothingSent();
        $post('register', ['name' => 'X', 'password' => 'secret-123', 'confirmed' => 'secret-123'])->assertNotFound();
    }
}
