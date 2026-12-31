<?php

namespace App\Jobs;

use App\Support\ShopMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;
use Modules\Mail\OrderPlacedMail;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;

/** Tells the shop owner about a new order. Queued, so the customer never waits for a mail server. */
class SendOrderMail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(public int $orderId)
    {
    }

    public function handle(): void
    {
        $order = Order::with('order_items')->find($this->orderId);
        $to    = ShopMail::ownerAddress();

        if ($order && $to) {
            ShopMail::send(fn () => Mail::to($to)->send(new OrderPlacedMail($order)));
        }
    }
}
