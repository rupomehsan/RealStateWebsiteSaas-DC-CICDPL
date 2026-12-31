<?php

namespace App\Console\Commands\Saas;

use App\Support\Crm;
use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;

class CrmDaily extends SaasCommand
{
    protected $signature = 'saas:crm';
    protected $description = 'Connect orders with customers where it was missed, plan the calls that plan themselves, and ring for those of today';

    public function handle(): int
    {
        Tenant::each(fn (Tenant $tenant) => tenancy()->runAs($tenant, function () {
            try {
                if (Crm::on()) {
                    Crm::catchUp(5000);
                    Crm::plan();
                    Crm::remind();
                }
            } catch (\Throwable $e) {
                report($e);              // one shop never stops the others
            }
        }));

        return self::SUCCESS;
    }
}
