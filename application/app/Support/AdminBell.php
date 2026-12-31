<?php

namespace App\Support;

use App\Events\AdminNotified;
use Illuminate\Support\Facades\DB;

/**
 * Notifications of the admin panels: kept in the table (the bell) and pushed live over Pusher.
 * A shop sees only its own; tenant id null is the platform's panel.
 */
class AdminBell
{
    public const SHOP_CREATED = 'shop.created';
    public const ORDER_PLACED = 'order.placed';
    public const FOLLOW_UP    = 'crm.followup';
    public const MESSAGE      = 'crm.message';
    public const INQUIRY      = 'estate.inquiry';
    private const KEEP_DAYS   = 60;

    /** Never throws: a notification must not stop an order or a signup. */
    public static function ring(?int $tenantId, string $type, ?string $target, string $text): void
    {
        try {
            $row = ['tenant_id' => $tenantId, 'type' => $type, 'target' => $target, 'text' => mb_substr($text, 0, 255), 'created_at' => now(), 'updated_at' => now()];
            $id  = DB::table('admin_notifications')->insertGetId($row);

            // old ones make room
            self::of($tenantId)->where('created_at', '<', now()->subDays(self::KEEP_DAYS))->delete();

            DB::afterCommit(function () use ($tenantId, $row, $id) {
                try {
                    AdminNotified::dispatch($tenantId, self::item((object) ($row + ['id' => $id, 'read_at' => null])));
                } catch (\Throwable $e) {
                    report($e);
                }
            });
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Rows of one panel; there is no query without this filter. */
    public static function of(?int $tenantId)
    {
        return DB::table('admin_notifications')
            ->when($tenantId === null, fn ($q) => $q->whereNull('tenant_id'), fn ($q) => $q->where('tenant_id', $tenantId));
    }

    public static function item(object $row): array
    {
        return [
            'id'     => (int) $row->id,
            'type'   => $row->type,
            'target' => $row->target,
            'text'   => $row->text,
            'read'   => $row->read_at !== null,
            'at'     => \Illuminate\Support\Carbon::parse($row->created_at)->toIso8601String(),
        ];
    }

    /** The app key makes it unique per server: a local copy and the live one may share a Pusher app. */
    public static function channel(?int $tenantId): string
    {
        return 'estate-' . substr(hash('sha256', 'bell' . config('app.key')), 0, 12) . '.' . ($tenantId === null ? 'platform' : 'shop.' . $tenantId);
    }

    /** What the browser needs to listen (the key is public), or null when Pusher is not set up. */
    public static function pusher(): ?array
    {
        $c = config('broadcasting.connections.pusher');

        return config('broadcasting.default') === 'pusher' && $c['key'] && $c['secret'] && $c['app_id']
            ? ['key' => $c['key'], 'cluster' => $c['options']['cluster']]
            : null;
    }
}
