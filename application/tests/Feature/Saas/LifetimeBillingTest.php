<?php

namespace Tests\Feature\Saas;

use App\Tenancy\Billing;
use App\Tenancy\ChangePlan;
use Modules\Management\SaaSManagement\Plan\Database\Models\Model as Plan;
use Modules\Management\SaaSManagement\Subscription\Database\Models\InvoiceModel as Invoice;
use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;
use Tests\TenancyTestCase;

/** Lifetime: paid once (or given by the platform owner), then never billed again. */
class LifetimeBillingTest extends TenancyTestCase
{
    private function price(string $slug, ?float $price): Plan
    {
        $plan = Plan::where('slug', $slug)->firstOrFail();
        $plan->update(['price_lifetime' => $price]);

        return $plan;
    }

    private function runSchedule(): void
    {
        foreach (['generate-renewal-invoices', 'mark-past-due', 'suspend-overdue', 'apply-plan-changes', 'send-trial-reminders', 'purge-cancelled'] as $command) {
            $this->artisan('saas:' . $command)->assertSuccessful();
        }
    }

    public function test_buying_lifetime_ends_all_billing(): void
    {
        $this->price('medium', 15000);
        $shop = $this->makeTenant('life-a', 'trialing', 'medium');
        $sub  = $this->makeSubscription($shop, 'trialing');
        $this->makeOwner($shop);
        $token = $this->loginToken($shop);
        $post  = fn ($path, $body = []) => $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, "api/v1/saas/billing/$path"), $body);

        $monthly = Billing::issueInvoice($sub);
        $number  = $post('checkout', ['plan' => 'medium', 'billing_cycle' => 'lifetime'])->assertCreated()->assertJsonPath('data.amount', '15000.00')->json('data.invoice_number');
        $this->assertSame('void', $monthly->fresh()->status);
        $invoice = Invoice::where('invoice_number', $number)->first();
        $this->assertNull($invoice->period_end);

        Billing::markPaid($invoice, 'bkash', 'TRX-LIFE');
        $sub->refresh();
        $this->assertTrue($sub->isLifetime());
        $this->assertSame('active', $sub->status);
        $this->assertSame('active', $shop->fresh()->status);

        $this->travel(5)->years();
        $this->runSchedule();
        $this->travelBack();
        $this->assertSame('active', $sub->fresh()->status);
        $this->assertSame(0, $sub->invoices()->where('status', 'unpaid')->count(), 'never billed again');

        $post('checkout', ['plan' => 'medium', 'billing_cycle' => 'monthly'])->assertStatus(422);
        $post('cancel')->assertStatus(422);
        $this->assertNull($sub->fresh()->cancel_at);
        $this->freshAuth()->withToken($token)->getJson($this->shopUrl($shop, 'api/v1/saas/billing'))->assertOk()->assertJsonPath('data.lifetime', true);
    }

    public function test_lifetime_needs_a_price(): void
    {
        $this->price('basic', null);
        $shop = $this->makeTenant('life-b', 'trialing', 'basic');
        $sub  = $this->makeSubscription($shop, 'trialing', null, null, 'lifetime');
        $this->makeOwner($shop);

        $this->withToken($this->loginToken($shop))->postJson($this->shopUrl($shop, 'api/v1/saas/billing/checkout'), ['plan' => 'basic', 'billing_cycle' => 'lifetime'])
            ->assertStatus(422)->assertJsonPath('data.code', 'no_lifetime');

        // Chosen at signup, price taken off since: a normal month, never a free invoice
        $invoice = Billing::issueInvoice($sub);
        $this->assertSame(['monthly', '499.00'], [$invoice->billing_cycle, $invoice->fresh()->amount]);
    }

    public function test_a_lifetime_shop_changes_plan(): void
    {
        $this->price('basic', 8000);
        $medium = $this->price('medium', 15000);
        $pro    = $this->price('pro', null);
        $shop   = $this->makeTenant('life-c', 'active', 'basic');
        $sub    = $this->makeSubscription($shop);
        Billing::setCycle($sub, 'lifetime');

        $this->assertSame(ChangePlan::ASK, ChangePlan::request($sub->fresh(), $pro)['result'], 'no lifetime price');
        $change = ChangePlan::request($sub->fresh(), $medium);
        $this->assertSame(7000.0, (float) $change['invoice']->amount, 'only the difference');
        Billing::markPaid($change['invoice'], 'manual', 'TRX-UP');
        $this->assertTrue($sub->fresh()->isLifetime());
        $this->assertSame($medium->id, $shop->fresh()->plan_id);
        $this->assertSame(ChangePlan::ASK, ChangePlan::request($sub->fresh(), Plan::where('slug', 'basic')->first())['result'], 'smaller plan');
    }

    public function test_platform_owner_gives_and_takes_lifetime(): void
    {
        $token = $this->platformToken();
        $api   = fn ($method, $path, $body = []) => $this->freshAuth()->withToken($token)->json($method, $this->platformUrl($path), $body);
        $shop  = $this->makeTenant('life-d', 'suspended', 'medium');
        $sub   = $this->makeSubscription($shop, 'suspended', now()->subDays(20));
        $mrr   = $api('GET', 'metrics')->json('data.mrr');

        $api('POST', "tenants/{$shop->id}/plan", ['plan_id' => $shop->plan_id, 'billing_cycle' => 'lifetime'])->assertOk();
        $this->assertTrue($sub->fresh()->isLifetime());
        $this->assertSame('active', $shop->fresh()->status);
        $this->assertSame($mrr, $api('GET', 'metrics')->json('data.mrr'), 'brings nothing per month');

        // Closing and opening it, or "free days", must not give it an end date
        $api('POST', "tenants/{$shop->id}/suspend")->assertOk();
        $api('POST', "tenants/{$shop->id}/activate", ['days' => 7])->assertOk();
        $this->assertTrue($sub->fresh()->isLifetime());
        $api('POST', "tenants/{$shop->id}/extend-trial", ['days' => 7])->assertStatus(422);

        $api('POST', "tenants/{$shop->id}/plan", ['plan_id' => $shop->plan_id, 'billing_cycle' => 'monthly'])->assertOk();
        $this->assertTrue($sub->fresh()->current_period_end->isFuture());

        // A new shop: paid already may be lifetime without a price, a trial may not
        $this->price('basic', null);
        $new = ['shop_name' => 'Gift', 'slug' => 'life-gift', 'owner_name' => 'G', 'email' => 'g@test.com', 'phone' => '01700000000', 'password' => 'secret-123', 'plan' => 'basic', 'billing_cycle' => 'lifetime'];
        \Illuminate\Support\Facades\Mail::fake();
        $api('POST', 'tenants', $new + ['paid' => false])->assertStatus(422)->assertJsonValidationErrors('billing_cycle');
        $api('POST', 'tenants', $new + ['paid' => true])->assertCreated();
        $gift = Tenant::where('slug', 'life-gift')->firstOrFail();
        $this->assertSame('active', $gift->status);
        $this->assertTrue($gift->subscription->isLifetime());
    }

    public function test_the_website_offers_lifetime_only_with_a_price(): void
    {
        $this->withoutVite();
        Plan::query()->update(['price_lifetime' => null]);
        $this->get($this->centralUrl('/'))->assertOk()->assertDontSee('data-cycle="lifetime"', false);

        $this->price('medium', 15000);
        $this->get($this->centralUrl('/') . '?lang=en')->assertOk()->assertSee('data-cycle="lifetime"', false)->assertSee('15,000');
        $this->get($this->centralUrl('/packages/medium') . '?lang=en')->assertOk()->assertSee('once for lifetime');
        $this->get($this->centralUrl('/packages/basic') . '?lang=en')->assertOk()->assertDontSee('once for lifetime');
    }
}
