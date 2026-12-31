<?php

namespace Modules\Management\SaaSManagement\Tenant\Controller;

use App\Http\Controllers\Controller as BaseController;
use App\Support\PlatformSettings;
use App\Tenancy\Billing;
use App\Tenancy\ChangePlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\SaaSManagement\Plan\Database\Models\Model as Plan;
use Modules\Management\SaaSManagement\Subscription\Database\Models\InvoiceModel as Invoice;
use Modules\Management\UserManagement\User\Database\Models\Model as User;

/**
 * The merchant's own SaaS screens (shop domain, logged in):
 *   GET  /api/v1/saas/shop                       status banner data
 *   GET  /api/v1/saas/billing                    plan, usage, invoices, plans
 *   POST /api/v1/saas/billing/checkout           invoice for a plan + cycle
 *   POST /api/v1/saas/billing/invoices/{no}/pay  manual bKash/Nagad TrxID
 *   POST /api/v1/saas/billing/change-plan        upgrade, or schedule a downgrade
 *   POST /api/v1/saas/billing/keep-plan          undo a scheduled downgrade
 *   POST /api/v1/saas/billing/cancel | resume
 */
class ShopController extends BaseController
{
    public function shop()
    {
        $tenant = tenant()->load('plan');
        $sub    = Billing::currentSubscription();

        return entityResponse([
            'name'          => $tenant->name,
            'slug'          => $tenant->slug,
            'status'        => $tenant->status,
            'plan'          => $tenant->plan?->only(['name', 'slug', 'package']),
            'trial_ends_at' => $tenant->trial_ends_at,
            'period_end'    => $sub?->current_period_end,
            'cancel_at'     => $sub?->cancel_at,
            'days_left'     => $sub?->current_period_end ? (int) max(0, ceil(now()->diffInHours($sub->current_period_end, false) / 24)) : null,
            'open_invoice'  => $sub ? Billing::openInvoice($sub)?->only(['invoice_number', 'amount', 'due_date']) : null,
            // an own domain that still waits for its DNS records
            'pending_domain' => $tenant->domains()->whereNull('verified_at')->orderBy('id')->value('domain'),
            'shop_url'      => tenant_url($tenant, '/'),
        ]);
    }

    /* ───────────────────────────── Billing ───────────────────────────── */

    public function billing()
    {
        $tenant = tenant()->load('plan');
        $sub    = Billing::currentSubscription();

        return entityResponse([
            'status'       => $tenant->status,
            'lifetime'     => (bool) $sub?->isLifetime(),
            'subscription' => $sub?->load(['plan:id,name,slug,package,price_monthly,price_yearly,price_lifetime', 'nextPlan:id,name,slug,package']),
            'limits'       => $tenant->plan?->limits ?? [],
            'usage'        => self::usage(),
            'invoices'     => Invoice::where('tenant_id', $tenant->id)->latest('id')->limit(24)
                ->get(['id', 'invoice_number', 'plan_id', 'kind', 'billing_cycle', 'amount', 'currency', 'status', 'due_date',
                    'period_start', 'period_end', 'paid_at', 'gateway', 'transaction_id', 'submitted_at', 'payment_submission', 'notes'])
                ->load('plan:id,name')
                ->each(fn ($i) => $i->setAttribute('can_pay', $sub !== null && Billing::canPay($i, $sub))
                    // why a payment was not accepted; notes on other invoices are the platform's own
                    ->setAttribute('void_reason', $i->status === 'void' && $i->notes !== 'Voided by admin' ? $i->notes : null)
                    ->makeHidden('notes')),
            'can_renew'    => $sub !== null && Billing::canRenew($sub),
            'renew_from'   => $sub?->current_period_end?->copy()->subDays(Billing::RENEW_DAYS),
            'plans'        => Plan::active()->orderBy('sort_order')->get(['id', 'name', 'slug', 'package', 'price_monthly', 'price_yearly', 'price_lifetime', 'limits']),
            'payment_info' => [
                // Where merchants send money: Admin → Settings → Payments of the platform
                'online'  => app(\App\Payments\PaymentManager::class)->enabled(),
                'contact' => \App\Support\SiteContent::contact(),       // when no way to pay is set yet
            ] + PlatformSettings::manualPayment(),
        ]);
    }

    public function checkout(Request $request)
    {
        $data = $request->validate([
            'plan'          => ['required', \Illuminate\Validation\Rule::exists('plans', 'slug')->where('is_active', true)],
            'billing_cycle' => ['required', \Illuminate\Validation\Rule::in(Billing::CYCLES)],
        ]);

        $sub = Billing::currentSubscription();
        if (!$sub) {
            return messageResponse('সাবস্ক্রিপশন পাওয়া যায়নি।', [], 404, 'error');
        }

        $plan = Plan::where('slug', $data['plan'])->firstOrFail();

        if (!$plan->sells($data['billing_cycle'])) {
            return messageResponse('এই প্ল্যানে আজীবনের দাম নেই।', ['code' => 'no_lifetime'], 422, 'error');
        }
        if ($sub->isLifetime() && (int) $sub->plan_id === (int) $plan->id) {
            return messageResponse('এই ওয়েবসাইটের আজীবনের প্ল্যান চালু আছে, আর কোনো পেমেন্ট লাগবে না।', ['code' => 'lifetime'], 422, 'error');
        }

        if ($answer = self::waitForReview($sub)) {
            return $answer;
        }

        // In a paid period another plan is a plan change (prorated or scheduled), not a renewal.
        // Lifetime is a new purchase: the full price, and it starts when it is paid.
        if ($sub->status === 'active' && ($sub->isLifetime() || $data['billing_cycle'] !== 'lifetime') && (int) $sub->plan_id !== (int) $plan->id && (int) $sub->next_plan_id !== (int) $plan->id) {
            return $this->planChange($sub, $plan);
        }

        if (!Billing::canRenew($sub, $data['billing_cycle'])) {
            return messageResponse(__('এই মেয়াদের পেমেন্ট করা আছে। পরের পেমেন্ট :date থেকে দেওয়া যাবে।', ['date' => $sub->current_period_end->copy()->subDays(Billing::RENEW_DAYS)->format('d/m/Y')]), ['code' => 'already_paid'], 422, 'error');
        }

        $invoice = Billing::issueInvoice($sub, $plan, $data['billing_cycle']);

        return messageResponse('ইনভয়েস তৈরি হয়েছে।', $invoice->only(['invoice_number', 'amount', 'currency', 'due_date', 'billing_cycle']), 201);
    }

    /** Upgrade now (after paying the difference) or move to a smaller plan when the period ends. */
    public function changePlan(Request $request)
    {
        $data = $request->validate([
            'plan' => ['required', \Illuminate\Validation\Rule::exists('plans', 'slug')->where('is_active', true)],
        ]);

        $sub  = Billing::currentSubscription();
        $plan = Plan::where('slug', $data['plan'])->firstOrFail();

        if (!$sub || in_array($sub->status, ['suspended', 'cancelled'], true)) {
            return messageResponse('আগে সাবস্ক্রিপশন চালু করুন।', ['code' => 'subscription_inactive'], 422, 'error');
        }
        if ((int) $sub->plan_id === (int) $plan->id) {
            return messageResponse('আপনি এখন এই প্ল্যানেই আছেন।', ['code' => 'same_plan'], 422, 'error');
        }
        if ($answer = self::waitForReview($sub)) {
            return $answer;
        }

        return $this->planChange($sub, $plan);
    }

    public function keepPlan()
    {
        if ($sub = Billing::currentSubscription()) {
            ChangePlan::cancelScheduled($sub);
        }

        return messageResponse('এখনকার প্ল্যানই থাকছে।');
    }

    /** Money is on its way for one invoice: no second one until we have looked at it */
    private static function waitForReview($sub)
    {
        return Billing::beingVerified($sub)
            ? messageResponse('আপনার আগের পেমেন্ট যাচাই করা হচ্ছে। যাচাই শেষ হলে আবার চেষ্টা করুন।', ['code' => 'in_review'], 422, 'error')
            : null;
    }

    private function planChange($sub, Plan $plan)
    {
        $change = ChangePlan::request($sub, $plan);

        return match ($change['result']) {
            ChangePlan::NOW       => messageResponse(__('এখন থেকে আপনি :plan প্ল্যানে আছেন।', ['plan' => $plan->name]), ['result' => 'now']),
            ChangePlan::PAY       => messageResponse(__('পেমেন্ট হলেই :plan প্ল্যান চালু হবে।', ['plan' => $plan->name]), ['result' => 'pay']
                + $change['invoice']->only(['invoice_number', 'amount', 'currency', 'due_date', 'billing_cycle']), 201),
            ChangePlan::ASK       => messageResponse('আজীবনের প্ল্যানে এই বদলটি করতে আমাদের সাথে যোগাযোগ করুন।', ['code' => 'lifetime'], 422, 'error'),
            ChangePlan::SCHEDULED => messageResponse(__(':date তারিখে :plan প্ল্যান চালু হবে। ততদিন এখনকার প্ল্যানই থাকবে।', ['date' => $change['at']->format('d/m/Y'), 'plan' => $plan->name]), ['result' => 'scheduled', 'at' => $change['at']]),
        };
    }

    public function submitPayment(Request $request, string $number)
    {
        $data = $request->validate([
            'method'         => 'required|in:bkash,nagad,rocket,bank',
            'transaction_id' => 'required|string|max:100',
            'sender_number'  => 'nullable|string|max:30',
        ]);

        $invoice = Invoice::where('tenant_id', tenancy()->id())->where('invoice_number', $number)->first();
        if (!$invoice || $invoice->status !== 'unpaid') {
            return messageResponse('এই ইনভয়েসে পেমেন্ট দেওয়া যাবে না।', [], 404, 'error');
        }
        if (!Billing::canPay($invoice)) {
            return messageResponse($invoice->submitted_at ? 'এই পেমেন্টের তথ্য আগেই জমা হয়েছে, যাচাই চলছে।' : 'এই মেয়াদের পেমেন্ট করা আছে।', [], 422, 'error');
        }

        if (Invoice::where('transaction_id', $data['transaction_id'])->exists()
            || Invoice::where('payment_submission->transaction_id', $data['transaction_id'])->where('id', '!=', $invoice->id)->exists()) {
            return messageResponse('এই Transaction ID আগে ব্যবহার হয়েছে।', [], 422, 'error');
        }

        // the first click wins, a second one changes nothing
        if (!Invoice::whereKey($invoice->id)->where('status', 'unpaid')->whereNull('submitted_at')->update(['submitted_at' => now()])) {
            return messageResponse('এই পেমেন্টের তথ্য আগেই জমা হয়েছে, যাচাই চলছে।', [], 422, 'error');
        }
        Billing::submitManualPayment($invoice, $data);

        return messageResponse('পেমেন্টের তথ্য জমা হয়েছে। যাচাই শেষে সাবস্ক্রিপশন চালু হবে।', $invoice->fresh()->only(['invoice_number', 'submitted_at']));
    }

    public function cancel()
    {
        $sub = Billing::currentSubscription();
        if (!$sub || in_array($sub->status, ['cancelled'], true)) {
            return messageResponse('বাতিল করার মতো সাবস্ক্রিপশন নেই।', [], 422, 'error');
        }
        if ($sub->isLifetime()) {
            return messageResponse('আজীবনের প্ল্যানে বাতিল করার কিছু নেই, কারণ আর কোনো বিল হবে না।', [], 422, 'error');
        }

        $sub->update(['cancel_at' => $sub->current_period_end && $sub->current_period_end->isFuture() ? $sub->current_period_end : now()]);

        return messageResponse('মেয়াদ শেষে সাবস্ক্রিপশন বাতিল হবে।', ['cancel_at' => $sub->cancel_at]);
    }

    public function resume()
    {
        $sub = Billing::currentSubscription();
        $sub?->update(['cancel_at' => null]);

        return messageResponse('বাতিলের অনুরোধ তুলে নেওয়া হয়েছে।');
    }

    /** What the shop currently uses, for the billing page. */
    public static function usage(): array
    {
        $dir = public_path('uploads/tenants/' . tenancy()->id());

        return [
            'products'             => Product::count(),
            'orders_this_month'    => Order::where('created_at', '>=', now()->startOfMonth())->count(),
            'staff'                => User::count(),
            'storage_mb'           => File::isDirectory($dir)
                ? round(collect(File::allFiles($dir))->sum(fn ($f) => $f->getSize()) / 1048576, 1)
                : 0,
        ];
    }
}
