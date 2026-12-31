<?php

namespace Tests\Feature\Saas;

use App\Tenancy\MagicLink;
use Tests\TenancyTestCase;

/** F4.3 — one-time login links. */
class MagicLoginTest extends TenancyTestCase
{
    public function test_magic_link_works_once_and_only_on_its_shop(): void
    {
        $a = $this->makeTenant('magic-a');
        $owner = $this->makeOwner($a);
        $url = MagicLink::url($a, $owner->id, '/admin#/billing');

        $this->get($url)->assertOk()->assertSee('auth_token')->assertSee(json_encode('/admin#/billing'), false);
        $this->get($url)->assertStatus(410);                                   // second use

        // same signed path on another shop: the user is not found there
        $b = $this->makeTenant('magic-b');
        $other = MagicLink::url($a, $owner->id);
        $this->get(str_replace('magic-a.', 'magic-b.', $other))->assertNotFound();
    }

    public function test_magic_link_signature_and_expiry_are_checked(): void
    {
        $a = $this->makeTenant('magic-c');
        $owner = $this->makeOwner($a);

        $this->get(MagicLink::url($a, $owner->id) . 'x')->assertForbidden();   // tampered signature

        $url = MagicLink::url($a, $owner->id);
        $this->travel(MagicLink::MINUTES + 1)->minutes();
        $this->get($url)->assertForbidden();                                  // expired
    }

    public function test_redirect_cannot_leave_the_admin_panel(): void
    {
        $this->assertSame('/admin#/dashboard', MagicLink::safeRedirect('https://evil.test'));
        $this->assertSame('/admin#/dashboard', MagicLink::safeRedirect('//evil.test'));
        $this->assertSame('/admin#/billing', MagicLink::safeRedirect('/admin#/billing'));
    }
}
