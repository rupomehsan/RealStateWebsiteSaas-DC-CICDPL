<?php

namespace Modules\Management\SaaSManagement\Tenant\Controller;

use App\Http\Controllers\Controller as BaseController;
use App\Support\DemoProducts;
use App\Support\ShopBackup;
use App\Support\ShopCache;
use App\Tenancy\TenantData;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** The "Download & backup" menu of a shop */
class BackupController extends BaseController
{
    /** Download all of the shop's data as JSON (also allowed when suspended / cancelled). */
    public function data()
    {
        $tenant = tenant();
        $path   = TenantData::export($tenant->id, storage_path('app/exports/' . $tenant->slug . '-' . now()->format('Ymd-His') . '-' . Str::random(6) . '.json'));
        $fresh = $tenant->fresh();
        $fresh->updateQuietly(['meta' => ['last_backup_at' => now()->toIso8601String()] + ($fresh->meta ?? [])]);

        return response()->download($path, $tenant->slug . '-export-' . now()->format('Y-m-d') . '.json', ['Content-Type' => 'application/json'])->deleteFileAfterSend();
    }

    /** The lists a shop owner reads: one zip of CSV files for Excel */
    public function lists()
    {
        $tenant = tenant();

        return $this->send(ShopBackup::zip($tenant->slug . '-lists', [], ShopBackup::lists($tenant->id)), 'lists');
    }

    public function pictures(string $kind = 'all')
    {
        abort_unless($kind === 'all' || in_array($kind, ShopBackup::kinds(), true), 404);
        $tenant = tenant();
        $files  = ShopBackup::files($tenant->id, $kind);
        if (!$files) {
            return messageResponse('There are no pictures of this kind yet.', [], 404, 'not_found');
        }

        return $this->send(ShopBackup::zip($tenant->slug . '-pictures', $files), $kind === 'all' ? 'pictures' : "pictures-$kind");
    }

    private function send(string $path, string $what)
    {
        return response()->download($path, tenant()->slug . "-$what-" . now()->format('Y-m-d') . '.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    public function summary()
    {
        return entityResponse(['last_backup_at' => tenant()->fresh()->meta['last_backup_at'] ?? null, 'pictures' => ShopBackup::pictures(tenant()->id)]);
    }

    public function clearCache()
    {
        ShopCache::bump();

        return messageResponse('The cache is empty. The website shows the newest data now.');
    }

    public function demo()
    {
        return entityResponse(['limit' => DemoProducts::LIMIT, 'products' => DemoProducts::query()->orderBy('id')->get(['id', 'name', 'sku', 'image', 'quantity'])->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'image' => $p->images()[0] ?? null, 'stock' => $p->quantity])]);
    }

    public function makeDemo(Request $request)
    {
        $data = $request->validate([
            'count' => 'required|integer|min:1|max:50', 'kind' => ['required', Rule::in(['mixed', ...DemoProducts::kinds()])],
            'category_id' => ['nullable', 'integer', tenant_exists('product_categories')],
        ]);

        return entityResponse(['made' => DemoProducts::make((int) $data['count'], $data['kind'], $data['category_id'] ?? null)], 201);
    }

    public function removeDemo()
    {
        return entityResponse(['removed' => DemoProducts::remove()]);
    }
}
