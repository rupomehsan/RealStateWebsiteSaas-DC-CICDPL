<?php

namespace App\Tenancy;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\Mail\SaasNoticeMail;
use Modules\Management\SaaSManagement\Plan\Database\Models\Model as Plan;
use Modules\Management\SaaSManagement\Subscription\Database\Models\InvoiceModel as Invoice;
use Modules\Management\SaaSManagement\Subscription\Database\Models\Model as Subscription;
use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;

/**
 * Invoice-based subscription billing.
 *
 *   invoice (unpaid) → merchant pays (manual TrxID now, gateway IPN later)
 *   → markPaid(): period extended, plan switched if the invoice says so,
 *     subscription + shop become active. Idempotent.
 */
class Billing
{
    public const CYCLES = ['monthly', 'yearly', 'lifetime'];

    public static function priceFor(Plan $plan, string $cycle): float
    {
        return (float) match ($cycle) {
            'yearly'   => $plan->price_yearly,
            'lifetime' => $plan->price_lifetime,
            default    => $plan->price_monthly,
        };
    }

    /** When a paid period ends; null for lifetime, which never does. */
    public static function addCycle(CarbonInterface $from, string $cycle): ?CarbonInterface
    {
        return match ($cycle) {
            'lifetime' => null,
            'yearly'   => $from->copy()->addYear(),
            default    => $from->copy()->addMonth(),
        };
    }

    public static function nextInvoiceNumber(): string
    {
        $prefix = 'INV-' . now()->format('Y') . '-';
        $last   = Invoice::where('invoice_number', 'like', $prefix . '%')->lockForUpdate()->max('invoice_number');
        $next   = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }

    /** A period that is already paid can be renewed only this many days before it ends */
    public const RENEW_DAYS = 7;

    /** May the next period be paid now? Not while the current one is paid and still runs for a while. */
    public static function canRenew(Subscription $sub, string $cycle = 'monthly'): bool
    {
        if ($sub->isLifetime()) {
            return false;
        }

        return $sub->status !== 'active' || $cycle === 'lifetime' || !$sub->current_period_end
            || $sub->current_period_end->lte(now()->addDays(self::RENEW_DAYS));
    }

    /** A payment that was handed in once waits for our answer; it cannot be handed in again. */
    public static function canPay(Invoice $invoice, ?Subscription $sub = null): bool
    {
        $sub ??= $invoice->subscription;

        return $invoice->status === 'unpaid' && !$invoice->submitted_at
            && ($invoice->kind === Invoice::UPGRADE || ($sub && self::canRenew($sub, $invoice->billing_cycle ?: 'monthly')));
    }

    /** The invoice whose TrxID we still have to check */
    public static function beingVerified(Subscription $sub): ?Invoice
    {
        return $sub->invoices()->where('status', 'unpaid')->whereNotNull('submitted_at')->latest('id')->first();
    }

    /** The open (unpaid) invoice of a subscription, if any. */
    public static function openInvoice(Subscription $sub): ?Invoice
    {
        return $sub->invoices()->where('status', 'unpaid')->latest('id')->first();
    }

    /**
     * Unpaid invoice for the next period (renewal) or for a plan change.
     * Re-uses an open invoice for the same plan + cycle; voids other open ones.
     */
    public static function issueInvoice(Subscription $sub, ?Plan $plan = null, ?string $cycle = null): Invoice
    {
        // A smaller plan chosen earlier starts with the period this invoice buys
        $plan  = $plan ?? $sub->nextPlan ?? $sub->plan;
        $cycle = $cycle ?? $sub->billing_cycle;
        if (!$plan->sells($cycle)) {
            $cycle = 'monthly';                                      // e.g. the lifetime price was taken off meanwhile
        }

        return DB::transaction(function () use ($sub, $plan, $cycle) {
            $open = $sub->invoices()->where('status', 'unpaid')->lockForUpdate()->get();

            $same = $open->first(fn ($i) => $i->kind === Invoice::RENEWAL && (int) $i->plan_id === (int) $plan->id && $i->billing_cycle === $cycle);
            if ($same) {
                return $same;
            }
            // An upgrade whose TrxID is waiting for review must stay payable
            $open->reject(fn ($i) => $i->kind === Invoice::UPGRADE && $i->submitted_at)
                ->each->update(['status' => 'void', 'notes' => 'Replaced by a newer invoice']);

            $start = $sub->current_period_end && $sub->current_period_end->isFuture() ? $sub->current_period_end : now();

            return Invoice::create([
                'tenant_id'       => $sub->tenant_id,
                'subscription_id' => $sub->id,
                'plan_id'         => $plan->id,
                'billing_cycle'   => $cycle,
                'invoice_number'  => self::nextInvoiceNumber(),
                'amount'          => self::priceFor($plan, $cycle),
                'currency'        => 'BDT',
                'status'          => 'unpaid',
                'due_date'        => $start->toDateString(),
                'period_start'    => $start,
                'period_end'      => self::addCycle($start, $cycle),
            ]);
        });
    }

    /** Merchant says "I paid with bKash, TrxID …". An admin confirms it later. */
    public static function submitManualPayment(Invoice $invoice, array $submission): Invoice
    {
        $invoice->update([
            'payment_submission' => $submission + ['submitted_by_user_id' => auth('api')->id()],
            'submitted_at'       => now(),
        ]);

        return $invoice;
    }

    /** Tells the owner that the payment has arrived and the plan is running. */
    private static function mailPaid(int $invoiceId): void
    {
        try {
            $invoice = Invoice::with('plan')->findOrFail($invoiceId);
            $tenant  = Tenant::findOrFail($invoice->tenant_id);
            if (!$tenant->owner_email) {
                return;
            }
            $end  = $invoice->subscription?->current_period_end;
            $rows = [
                [['প্ল্যান'], (string) $invoice->plan?->name],
                [['টাকা'], '৳' . number_format((float) $invoice->amount)],
                [['ইনভয়েস'], $invoice->invoice_number],
                [['মেয়াদ'], $invoice->subscription?->isLifetime() ? ['আজীবন'] : ($end ? [':date পর্যন্ত', ['date' => $end->format('d M Y')]] : '-')],
                [['অ্যাডমিন লগইন'], tenant_url($tenant, '/login')],
                [['ইমেইল'], $tenant->owner_email],
            ];
            Mail::to($tenant->owner_email)->queue(new SaasNoticeMail(['পেমেন্ট পেয়েছি, আপনার প্ল্যান চালু ✓'], ['ধন্যবাদ! :shop ওয়েবসাইটের পেমেন্ট নিশ্চিত হয়েছে।', ['shop' => $tenant->name]], tenant_url($tenant, '/admin#/billing'), ['বিলিং পেজ খুলুন'], $rows));
        } catch (\Throwable $e) {
            report($e);                                              // a mail problem must not undo the payment
        }
    }

    /**
     * Confirm a payment. Safe to call twice (a duplicate IPN, a double click):
     * the period is extended only once.
     */
    public static function markPaid(Invoice $invoice, string $gateway, ?string $transactionId = null, array $payload = []): Invoice
    {
        return DB::transaction(function () use ($invoice, $gateway, $transactionId, $payload) {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($invoice->status === 'paid') {
                return $invoice;                                     // idempotent
            }
            if ($invoice->status === 'void') {
                throw new \RuntimeException('A void invoice cannot be paid.');
            }

            $invoice->update([
                'status'          => 'paid',
                'paid_at'         => now(),
                'gateway'         => $gateway,
                'transaction_id'  => $transactionId ?: ($invoice->payment_submission['transaction_id'] ?? null),
                'gateway_payload' => $payload ?: null,
            ]);
            DB::afterCommit(fn () => self::mailPaid($invoice->id));

            $sub   = Subscription::whereKey($invoice->subscription_id)->lockForUpdate()->firstOrFail();
            $plan  = Plan::find($invoice->plan_id) ?? $sub->plan;

            // An upgrade invoice is only the price difference: the plan changes, the period
            // never grows. Paid late (period over), the shop still has to renew.
            if ($invoice->kind === Invoice::UPGRADE) {
                ChangePlan::apply($sub, $plan, 'invoice ' . $invoice->invoice_number);

                return $invoice->fresh();
            }

            $cycle = $invoice->billing_cycle ?: $sub->billing_cycle;
            // Paying early (during the trial or before renewal) never loses remaining days
            $start = $cycle !== 'lifetime' && $sub->current_period_end?->isFuture() ? $sub->current_period_end : now();

            // Paid ahead for a smaller plan: it starts when the current period ends
            $waits = (int) $sub->next_plan_id === (int) $plan->id && $sub->plan_changes_at?->isFuture();

            $sub->update([
                'billing_cycle'        => $cycle,
                'status'               => 'active',
                'current_period_start' => $start,
                'current_period_end'   => self::addCycle($start, $cycle),
                'cancel_at'            => null,
            ]);

            Tenant::whereKey($sub->tenant_id)->update([
                'status'       => 'active',
                'suspended_at' => null,
            ]);

            if ($cycle === 'lifetime') {                             // nothing is ever due again
                self::voidOpen($sub, 'Lifetime');
                $sub->update(['next_plan_id' => null, 'plan_changes_at' => null]);
            }

            if (!$waits || $cycle === 'lifetime') {
                ChangePlan::apply($sub, $plan, 'invoice ' . $invoice->invoice_number);
            }

            return $invoice->fresh();
        });
    }

    /** Platform owner: make a shop lifetime, or put a lifetime shop back on a paid period, without an invoice. */
    public static function setCycle(Subscription $sub, string $cycle): void
    {
        $wasLifetime = $sub->isLifetime();
        $sub->update(['billing_cycle' => $cycle]);

        if ($cycle === 'lifetime' && !$wasLifetime) {
            self::voidOpen($sub, 'Lifetime');
            $sub->update(['status' => 'active', 'current_period_start' => now(), 'current_period_end' => null,
                'cancel_at' => null, 'next_plan_id' => null, 'plan_changes_at' => null]);
            Tenant::whereKey($sub->tenant_id)->update(['status' => 'active', 'suspended_at' => null]);
        } elseif ($cycle !== 'lifetime' && $wasLifetime) {
            $sub->update(['current_period_start' => now(), 'current_period_end' => self::addCycle(now(), $cycle)]);
        }
    }

    private static function voidOpen(Subscription $sub, string $why): void
    {
        $sub->invoices()->where('status', 'unpaid')->update(['status' => 'void', 'notes' => $why]);
    }

    /** Current shop's subscription (central model, so filter by hand). */
    public static function currentSubscription(): ?Subscription
    {
        return tenancy()->id()
            ? Subscription::where('tenant_id', tenancy()->id())->latest('id')->first()
            : null;
    }
}
