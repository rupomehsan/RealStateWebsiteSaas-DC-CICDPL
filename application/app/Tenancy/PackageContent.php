<?php

namespace App\Tenancy;

use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;

/**
 * What a shop gets per package.
 *
 * config tenancy.provision_seeders: what a shop needs to work. New shops get "common" plus
 * their package's list and are otherwise empty. A shop that changes package gets the new
 * package's list, but only for tables that are still empty: what the owner wrote (or
 * trashed) is never touched.
 *
 * config tenancy.sample_seeders: example products and texts, for our demo shops only.
 */
class PackageContent
{
    /** @return class-string[] */
    public static function seeders(string $package): array
    {
        return array_merge(
            config('tenancy.provision_seeders.common', []),
            config("tenancy.provision_seeders.$package", [])
        );
    }

    public static function packageOf(Tenant $tenant): string
    {
        return $tenant->plan?->package ?: config('packages.default');
    }

    /** Fill a brand-new shop. */
    public static function provision(Tenant $tenant): void
    {
        app(TenantManager::class)->runAs($tenant, function () use ($tenant) {
            foreach (self::seeders(self::packageOf($tenant)) as $seeder) {
                app($seeder)->run();
            }
        });
    }

    /** Example products and texts. For demo shops: a real shop starts empty. */
    public static function addSample(Tenant $tenant): void
    {
        app(TenantManager::class)->runAs($tenant, function () use ($tenant) {
            foreach (config('tenancy.sample_seeders.' . self::packageOf($tenant), []) as $seeder) {
                app($seeder)->run();
            }
        });
    }

    /** Fill only what the shop has never used. Returns the seeders that ran. */
    public static function fillEmpty(Tenant $tenant): array
    {
        return app(TenantManager::class)->runAs($tenant, function () use ($tenant) {
            // Decide first: one seeder's rows must not make the next one look "used"
            $needed = array_values(array_filter(
                config('tenancy.provision_seeders.' . self::packageOf($tenant), []),
                fn ($seeder) => !self::used($seeder::$model)
            ));

            foreach ($needed as $seeder) {
                app($seeder)->run();
            }

            return $needed;
        });
    }

    /**
     * Give a shop the current sample content in place of the old one, only for tables
     * whose rows were never edited. Rows keep their ids, so orders and links stay valid.
     * Returns the seeders that were refreshed.
     */
    public static function refreshUntouched(Tenant $tenant): array
    {
        return app(TenantManager::class)->runAs($tenant, function () use ($tenant) {
            $done = [];

            foreach (config('tenancy.sample_seeders.' . self::packageOf($tenant), []) as $seeder) {
                $model = $seeder::$model;
                $soft  = in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($model), true);
                $old   = ($soft ? $model::withTrashed() : $model::query())->orderBy('id')->get();

                $edited = $old->contains(fn ($row) => ($soft && $row->trashed())
                    || !$row->created_at || !$row->updated_at || $row->updated_at->gt($row->created_at->copy()->addSeconds(5)));

                if ($old->isEmpty() || $edited) {
                    continue;
                }

                $ok = \Illuminate\Support\Facades\DB::transaction(function () use ($seeder, $model, $old) {
                    app($seeder)->run();
                    $new  = $model::query()->whereNotIn('id', $old->pluck('id'))->orderBy('id')->get();
                    $same = $new->count() === $old->count();   // otherwise the owner added or removed rows

                    foreach ($new as $i => $row) {
                        if ($same) {
                            $keep = array_diff_key($row->getAttributes(), array_flip(['id', 'slug', 'tenant_id', 'created_at', 'updated_at']));
                            // links between rows (parent_category_id …) point at the new copies, which go away: keep the old ones
                            $keep = array_filter($keep, fn ($column) => !str_ends_with($column, '_id'), ARRAY_FILTER_USE_KEY);
                            $target = $old[$i];
                            $target->timestamps = false;
                            $target->setRawAttributes(array_merge($target->getAttributes(), $keep));
                            $target->save();
                        }
                        $row->forceDelete();
                    }

                    return $same;
                });

                if ($ok) {
                    $done[] = $seeder;
                }
            }

            \Illuminate\Support\Facades\Cache::forget(tenant_key('homepage-cms'));   // the landing page has its own cache

            return $done;
        });
    }

    private static function used(string $model): bool
    {
        $query = $model::query();

        // Trashed rows count: the owner had them and removed them on purpose
        return in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($model), true)
            ? $query->withTrashed()->exists()
            : $query->exists();
    }
}
