<?php

namespace Tests\Feature\Saas;

use App\Tenancy\Billing;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\SaaSManagement\Subscription\Database\Models\InvoiceModel as Invoice;
use Tests\TenancyTestCase;

/** F5.2 + F5.4 — subscription gate, billing page API, manual payments. */
class BillingTest extends TenancyTestCase
{
    public function test_suspended_shop_admin_is_read_only_but_billing_works(): void
    {
        $shop = $this->makeTenant('bill-a', 'suspended');
        $this->makeSubscription($shop, 'suspended', now()->subDays(10));
        $this->makeOwner($shop);
        $token = $this->loginToken($shop);                               // login still allowed

        $this->freshAuth()->withToken($token)->getJson($this->shopUrl($shop, 'api/v1/products'))->assertOk();
        $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, 'api/v1/products/store'), ['name' => 'X', 'regular_price' => 1])
            ->assertStatus(402)->assertJsonPath('code', 'subscription_inactive');

        $this->freshAuth()->withToken($token)->getJson($this->shopUrl($shop, 'api/v1/saas/billing'))->assertOk();
        $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, 'api/v1/saas/billing/checkout'), ['plan' => 'pro', 'billing_cycle' => 'monthly'])
            ->assertCreated();
    }

    public function test_billing_page_data_and_banner(): void
    {
        $shop = $this->makeTenant('bill-b', 'trialing', 'medium');
        $this->makeSubscription($shop, 'trialing', now()->addDays(5));
        $this->makeOwner($shop);
        tenancy()->runAs($shop, fn () => Product::create(['name' => 'P', 'status' => 'active']));
        $token = $this->loginToken($shop);

        $this->freshAuth()->withToken($token)->getJson($this->shopUrl($shop, 'api/v1/saas/billing'))
            ->assertOk()
            ->assertJsonPath('data.usage.products', 1)
            ->assertJsonPath('data.limits.custom_domain', true)
            ->assertJsonCount(3, 'data.plans');

        $this->freshAuth()->withToken($token)->getJson($this->shopUrl($shop, 'api/v1/saas/shop'))
            ->assertOk()->assertJsonPath('data.status', 'trialing')->assertJsonPath('data.days_left', 5);
    }

    public function test_billing_is_owner_only(): void
    {
        $shop = $this->makeTenant('bill-c');
        $this->makeSubscription($shop);
        $this->makeStaff($shop, ['settings-edit']);

        $this->freshAuth()->withToken($this->loginToken($shop, 'staff@shop.test'))
            ->getJson($this->shopUrl($shop, 'api/v1/saas/billing'))->assertForbidden();
    }

    public function test_checkout_reuses_or_replaces_the_open_invoice(): void
    {
        $shop = $this->makeTenant('bill-d', 'active', 'basic');
        $this->makeSubscription($shop, 'active', now()->addDays(2));
        $this->makeOwner($shop);
        $token = $this->loginToken($shop);
        $checkout = fn ($plan, $cycle = 'monthly') => $this->freshAuth()->withToken($token)
            ->postJson($this->shopUrl($shop, 'api/v1/saas/billing/checkout'), ['plan' => $plan, 'billing_cycle' => $cycle]);

        $first = $checkout('medium')->assertCreated()->json('data.invoice_number');
        $this->assertSame($first, $checkout('medium')->json('data.invoice_number'), 'same plan → same invoice');

        $yearly = $checkout('basic', 'yearly')->assertCreated();
        $this->assertEquals(4990, $yearly->json('data.amount'));
        $this->assertSame('void', Invoice::where('invoice_number', $first)->value('status'));
        $this->assertSame(1, Invoice::where('tenant_id', $shop->id)->where('status', 'unpaid')->count());
    }

    public function test_downgrade_keeps_the_data(): void
    {
        $shop = $this->makeTenant('bill-e', 'active', 'pro');
        $this->makeSubscription($shop);
        $this->makeOwner($shop);
        tenancy()->runAs($shop, fn () => collect(range(1, 3))->each(fn ($i) => Product::create(['name' => "P$i", 'status' => 'active'])));

        $this->freshAuth()->withToken($this->loginToken($shop))->postJson($this->shopUrl($shop, 'api/v1/saas/billing/checkout'),
            ['plan' => 'basic', 'billing_cycle' => 'monthly'])->assertSuccessful();
        tenancy()->runAs($shop, fn () => $this->assertSame(3, Product::count(), 'nothing deleted'));
    }

    public function test_manual_payment_submission_and_confirmation(): void
    {
        $shop = $this->makeTenant('bill-f', 'trialing', 'basic');
        $sub  = $this->makeSubscription($shop, 'trialing', now()->addDays(4));
        $this->makeOwner($shop);
        $token = $this->loginToken($shop);

        $number = $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, 'api/v1/saas/billing/checkout'),
            ['plan' => 'medium', 'billing_cycle' => 'monthly'])->json('data.invoice_number');

        $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, "api/v1/saas/billing/invoices/{$number}/pay"),
            ['method' => 'bkash', 'transaction_id' => 'TRX123', 'sender_number' => '01711111111'])->assertOk();

        $invoice = Invoice::where('invoice_number', $number)->first();
        $this->assertSame('TRX123', $invoice->payment_submission['transaction_id']);
        $this->assertSame('unpaid', $invoice->status, 'waits for an admin to confirm');

        // confirm (what the platform panel does) — twice, to prove idempotency
        $periodEndBefore = $sub->current_period_end->copy();
        Billing::markPaid($invoice, 'bkash');
        Billing::markPaid($invoice, 'bkash');

        $sub->refresh();
        $this->assertSame('active', $sub->status);
        $this->assertSame('medium', $sub->plan->slug, 'plan switched by the invoice');
        $this->assertTrue($sub->current_period_end->isSameDay($periodEndBefore->copy()->addMonth()), 'trial days kept, one month added once');
        $this->assertSame('active', $shop->fresh()->status);
        $this->assertSame('TRX123', $invoice->fresh()->transaction_id);

        // the same TrxID cannot be reused on another invoice
        $next = $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, 'api/v1/saas/billing/checkout'),
            ['plan' => 'pro', 'billing_cycle' => 'monthly'])->json('data.invoice_number');
        $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, "api/v1/saas/billing/invoices/{$next}/pay"),
            ['method' => 'bkash', 'transaction_id' => 'TRX123'])->assertStatus(422);
    }

    public function test_paying_reopens_a_suspended_shop_and_void_invoices_cannot_be_paid(): void
    {
        $this->withoutVite();
        $shop = $this->makeTenant('bill-g', 'suspended');
        $sub  = $this->makeSubscription($shop, 'suspended', now()->subDays(12));
        $this->get($this->shopUrl($shop, '/'))->assertStatus(402);

        $invoice = Billing::issueInvoice($sub);
        Billing::markPaid($invoice, 'manual', 'TRX-REOPEN');

        $this->assertTrue($sub->fresh()->current_period_end->isSameDay(now()->addMonth()), 'new period starts today');
        $this->get($this->shopUrl($shop, '/'))->assertOk();

        $void = Billing::issueInvoice($sub->fresh(), null, 'yearly');
        $void->update(['status' => 'void']);
        $this->expectException(\RuntimeException::class);
        Billing::markPaid($void, 'manual');
    }

    public function test_cancel_and_resume(): void
    {
        $shop = $this->makeTenant('bill-h');
        $sub  = $this->makeSubscription($shop, 'active', now()->addDays(10));
        $this->makeOwner($shop);
        $token = $this->loginToken($shop);

        $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, 'api/v1/saas/billing/cancel'))->assertOk();
        $this->assertTrue($sub->fresh()->cancel_at->isSameDay(now()->addDays(10)));

        $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, 'api/v1/saas/billing/resume'))->assertOk();
        $this->assertNull($sub->fresh()->cancel_at);
    }

    public function test_a_paid_period_is_not_paid_twice(): void
    {
        $shop = $this->makeTenant('bill-once', 'trialing', 'basic');
        $sub  = $this->makeSubscription($shop, 'trialing', now()->addDays(10));
        $this->makeOwner($shop);
        $token = $this->loginToken($shop);
        $post  = fn (string $path, array $data) => $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, "api/v1/saas/billing/$path"), $data);
        $page  = fn () => $this->freshAuth()->withToken($token)->getJson($this->shopUrl($shop, 'api/v1/saas/billing'))->assertOk()->json('data');
        $basic = ['plan' => 'basic', 'billing_cycle' => 'monthly'];

        $number = $post('checkout', $basic)->assertCreated()->json('data.invoice_number');
        $this->assertTrue($page()['invoices'][0]['can_pay']);
        $post("invoices/$number/pay", ['method' => 'bkash', 'transaction_id' => 'ONE1'])->assertOk();

        // handed in once: not again, and no other invoice may replace it
        $post("invoices/$number/pay", ['method' => 'bkash', 'transaction_id' => 'TWO2'])->assertStatus(422);
        $post('checkout', ['plan' => 'basic', 'billing_cycle' => 'yearly'])->assertStatus(422)->assertJsonPath('data.code', 'in_review');
        $post('change-plan', ['plan' => 'pro'])->assertStatus(422);
        $invoice = Invoice::where('invoice_number', $number)->first();
        $this->assertSame(['unpaid', 'ONE1'], [$invoice->status, $invoice->payment_submission['transaction_id']]);

        // paid: the next payment opens a week before the end
        Billing::markPaid($invoice, 'bkash');
        $post('checkout', $basic)->assertStatus(422)->assertJsonPath('data.code', 'already_paid');
        $early = Billing::issueInvoice($sub->fresh());
        $post("invoices/{$early->invoice_number}/pay", ['method' => 'bkash', 'transaction_id' => 'THREE3'])->assertStatus(422);
        $this->assertFalse($page()['can_renew']);

        $this->travelTo($sub->fresh()->current_period_end->copy()->subDays(6));
        $this->assertTrue($page()['can_renew']);
        $post("invoices/{$early->invoice_number}/pay", ['method' => 'bkash', 'transaction_id' => 'THREE3'])->assertOk();
    }
}
