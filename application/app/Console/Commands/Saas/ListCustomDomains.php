<?php

namespace App\Console\Commands\Saas;

use Illuminate\Console\Command;
use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;
use Modules\Management\SaaSManagement\Tenant\Database\Models\TenantDomainModel as Domain;

/**
 * Read by infrastructure/scripts/custom-domains.sh on the server. The first line carries the
 * number of domains, so the script can tell "no domains" from "the app did not answer".
 */
class ListCustomDomains extends Command
{
    protected $signature = 'saas:custom-domains';
    protected $description = 'List the verified custom domains the web server has to serve';

    public function handle(): int
    {
        $domains = Domain::whereNotNull('verified_at')->whereIn('tenant_id', Tenant::select('id'))
            ->orderBy('domain')->get()
            ->reject(fn (Domain $d) => $d->isPlatformSubdomain())
            ->pluck('domain');

        $this->line('domains: ' . $domains->count());
        $domains->each(fn ($host) => $this->line($host));

        return self::SUCCESS;
    }
}
