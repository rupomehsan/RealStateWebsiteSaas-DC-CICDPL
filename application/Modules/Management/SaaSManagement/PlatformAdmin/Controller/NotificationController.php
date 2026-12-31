<?php

namespace Modules\Management\SaaSManagement\PlatformAdmin\Controller;

use App\Http\Controllers\Controller as BaseController;
use App\Support\AdminBell;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;

/**
 * The bell of both admin panels: /api/v1/notifications on a shop's domain, /api/platform/notifications
 * on the main one. The domain decides whose notifications they are, never the request.
 */
class NotificationController extends BaseController
{
    public function index()
    {
        $of = AdminBell::of(tenancy()->id());

        return entityResponse([
            'items'   => (clone $of)->latest('id')->limit(20)->get()->map([AdminBell::class, 'item']),
            'unread'  => (clone $of)->whereNull('read_at')->count(),
            'pusher'  => AdminBell::pusher(),
            'channel' => 'private-' . AdminBell::channel(tenancy()->id()),
        ]);
    }

    /** One (id) or all of them */
    public function read(Request $request)
    {
        $data = $request->validate(['id' => 'nullable|integer']);

        AdminBell::of(tenancy()->id())->whereNull('read_at')
            ->when($data['id'] ?? null, fn ($q, $id) => $q->where('id', $id))
            ->update(['read_at' => now()]);

        return messageResponse('ঠিক আছে');
    }

    /** Pusher asks this before a panel may listen: only to its own channel. */
    public function auth(Request $request)
    {
        $data = $request->validate(['socket_id' => ['required', 'regex:/\A\d+\.\d+\z/'], 'channel_name' => 'required|string']);

        if (!AdminBell::pusher() || $data['channel_name'] !== 'private-' . AdminBell::channel(tenancy()->id())) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response(Broadcast::connection('pusher')->getPusher()->authorizeChannel($data['channel_name'], $data['socket_id']), 200, ['Content-Type' => 'application/json']);
    }
}
