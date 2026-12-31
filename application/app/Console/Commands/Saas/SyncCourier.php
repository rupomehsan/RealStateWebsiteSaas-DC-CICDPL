<?php

namespace App\Console\Commands\Saas;

use App\Support\Steadfast;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;

class SyncCourier extends SaasCommand
{
    protected $signature = 'saas:sync-courier';
    protected $description = 'Read the status of parcels that are on their way with Steadfast';

    public function handle(): int
    {
        $done = 0;

        Tenant::whereIn('status', ['active', 'trialing', 'past_due'])->each(function (Tenant $tenant) use (&$done) {
            tenancy()->runAs($tenant, function () use (&$done) {
                if (!Steadfast::ready()) {
                    return;
                }
                // longest unchecked first, so a big shop gets through all of them over the runs
                $orders = Order::where('courier', 'steadfast')->whereNotNull('courier_consignment_id')->where('order_status', 'shipped')
                    ->where('courier_sent_at', '>=', now()->subDays(60))->orderBy('courier_checked_at')->limit(200)->get();
                foreach ($orders as $order) {
                    try {
                        Steadfast::refresh($order);
                        $done++;
                    } catch (\DomainException) {
                        return;     // wrong keys or no connection: the next ones would fail as well
                    }
                }
            });
        });

        $this->info("Checked: {$done}");

        return self::SUCCESS;
    }
}
