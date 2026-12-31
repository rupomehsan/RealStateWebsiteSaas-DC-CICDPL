<?php

namespace App\Tenancy;

use App\Http\Middleware\IdentifyTenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;

/** Helpers for "all data of one shop": export, purge, storage usage. */
class TenantData
{
    /** Tables with tenant_id that hold platform records, not shop content. */
    public const CENTRAL = ['tenant_domains', 'subscriptions', 'invoices', 'platform_audit_logs'];

    /** Every shop-content table (has tenant_id), discovered from the schema. */
    public static function tables(): array
    {
        return collect(DB::select(
            "SELECT DISTINCT TABLE_NAME AS t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'tenant_id' ORDER BY TABLE_NAME"
        ))->pluck('t')->diff(self::CENTRAL)->values()->all();
    }

    public static function uploadDir(int $tenantId): string
    {
        return public_path('uploads/tenants/' . $tenantId);
    }

    public static function storageBytes(int $tenantId): int
    {
        $dir = self::uploadDir($tenantId);

        return File::isDirectory($dir) ? (int) collect(File::allFiles($dir))->sum(fn ($f) => $f->getSize()) : 0;
    }

    /**
     * Remove a shop for good: every row, login, address and uploaded file. No way back.
     * Its slug and domains are free again at once.
     *
     * Paid invoices are the platform's own income, so they stay, on a nameplate of the
     * shop (soft-deleted, no contact details). Without them nothing stays.
     */
    public static function destroy(Tenant $tenant): void
    {
        $hosts = $tenant->domains()->pluck('domain')->push($tenant->slug . '.' . config('tenancy.base_domain'));

        DB::transaction(function () use ($tenant) {
            $of = fn (string $table) => DB::table($table)->where('tenant_id', $tenant->id);

            DB::table('oauth_access_tokens')->whereIn('user_id', $of('users')->pluck('id'))->delete();
            DB::table('role_permission')->whereIn('role_id', $of('roles')->pluck('id'))->delete();
            foreach (self::tables() as $table) {
                $of($table)->delete();
            }
            $of('tenant_domains')->delete();
            $of('invoices')->where('status', '!=', 'paid')->delete();

            if (!$of('invoices')->exists()) {
                $of('subscriptions')->delete();
                $tenant->forceDelete();

                return;
            }

            $of('subscriptions')->update(['status' => 'cancelled', 'next_plan_id' => null]);
            $tenant->update([
                'slug' => 'deleted-' . $tenant->id, 'status' => 'cancelled', 'owner_user_id' => null, 'owner_email' => null, 'owner_phone' => null,
                'meta' => ['cancelled_at' => now()->toIso8601String(), 'purged_at' => now()->toIso8601String()],
            ]);
            $tenant->delete();
        });

        $hosts->each(fn (string $host) => IdentifyTenant::forgetHost($host));
        File::deleteDirectory(self::uploadDir($tenant->id));
    }

    /** Write all of a shop's rows to a JSON file; returns the file path. */
    public static function export(int $tenantId, string $path): string
    {
        File::ensureDirectoryExists(dirname($path));
        $out = fopen($path, 'w');

        fwrite($out, '{"exported_at":' . json_encode(now()->toIso8601String()) . ',"tenant_id":' . $tenantId . ',"tables":{');
        foreach (self::tables() as $i => $table) {
            fwrite($out, ($i ? ',' : '') . json_encode($table) . ':[');
            $first = true;
            foreach (DB::table($table)->where('tenant_id', $tenantId)->orderBy(DB::raw('1'))->cursor() as $row) {
                $row = (array) $row;
                unset($row['password'], $row['remember_token']);       // never export secrets
                fwrite($out, ($first ? '' : ',') . json_encode($row, JSON_UNESCAPED_UNICODE));
                $first = false;
            }
            fwrite($out, ']');
        }

        $dir   = self::uploadDir($tenantId);
        $files = File::isDirectory($dir) ? collect(File::allFiles($dir))->map(fn ($f) => str_replace(public_path() . DIRECTORY_SEPARATOR, '', $f->getPathname()))->values()->all() : [];
        fwrite($out, '},"upload_files":' . json_encode(str_replace('\\', '/', $files)) . '}');
        fclose($out);

        return $path;
    }
}
