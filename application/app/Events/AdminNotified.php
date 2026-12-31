<?php

namespace App\Events;

use App\Support\AdminBell;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

/** Pushes one bell notification to the open admin panels of one shop, or of the platform. */
class AdminNotified implements ShouldBroadcast
{
    use Dispatchable;

    public int $tries = 2;

    /** @param array{id:int, type:string, target:?string, text:string, read:bool, at:?string} $item */
    public function __construct(public ?int $tenantId, public array $item)
    {
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel(AdminBell::channel($this->tenantId));
    }

    public function broadcastAs(): string
    {
        return 'notified';
    }

    public function broadcastWith(): array
    {
        return $this->item;
    }
}
