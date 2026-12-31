<?php

namespace App\Console\Commands\Saas;

use Modules\Management\SaaSManagement\Subscription\Database\Models\Model as Subscription;

class MarkPastDue extends SaasCommand
{
    protected $signature = 'saas:mark-past-due';
    protected $description = 'Close cancelled subscriptions at period end; mark unpaid active ones past_due';

    public function handle(): int
    {
        // 1) Cancellation requested by the merchant has taken effect
        $cancelled = 0;
        Subscription::with('tenant')
            ->whereNotIn('status', ['cancelled'])
            ->whereNotNull('cancel_at')
            ->where('cancel_at', '<=', now())
            ->each(function (Subscription $sub) use (&$cancelled) {
                $meta = array_merge($sub->tenant->meta ?? [], ['cancelled_at' => now()->toIso8601String()]);
                $this->setStatus($sub, 'cancelled', ['meta' => $meta]);
                $sub->invoices()->where('status', 'unpaid')->update(['status' => 'void', 'notes' => 'Subscription cancelled']);
                $cancelled++;
            });

        // 2) Period over, not paid → grace period starts
        $pastDue = 0;
        Subscription::with('tenant')
            ->where('status', 'active')
            ->where('current_period_end', '<', now())
            ->each(function (Subscription $sub) use (&$pastDue) {
                $this->setStatus($sub, 'past_due');
                $pastDue++;

                $grace = config('tenancy.grace_days');
                $this->notify($sub->tenant, ['পেমেন্ট বাকি আছে'],
                    [':shop: সাবস্ক্রিপশনের মেয়াদ শেষ হয়েছে। :days দিনের মধ্যে পেমেন্ট না হলে ওয়েবসাইট সাময়িকভাবে বন্ধ হবে।', ['shop' => $sub->tenant->name, 'days' => $grace]]);
            });

        $this->info("Cancelled: {$cancelled}, past due: {$pastDue}");

        return self::SUCCESS;
    }
}
