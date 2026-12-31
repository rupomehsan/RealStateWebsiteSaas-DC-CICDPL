<?php

namespace App\Console\Commands\Saas;

use App\Tenancy\PackageContent;
use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;

/** After the sample content of a package changed: update demo (and older) shops that still show the old, unedited sample. */
class RefreshSample extends SaasCommand
{
    protected $signature = 'saas:refresh-sample {shop* : Slug of each shop}';
    protected $description = 'Replace unedited sample content of the given shops with the current sample';

    public function handle(): int
    {
        foreach ($this->argument('shop') as $slug) {
            $tenant = Tenant::where('slug', $slug)->first();
            if (!$tenant) {
                $this->error("$slug: no such shop");
                continue;
            }

            $done = PackageContent::refreshUntouched($tenant);
            $this->info("$slug: " . count($done) . ' refreshed');
            foreach ($done as $seeder) {
                $this->line('  ' . $seeder::$model);
            }
        }

        return self::SUCCESS;
    }
}
