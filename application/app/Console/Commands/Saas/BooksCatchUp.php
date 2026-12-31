<?php

namespace App\Console\Commands\Saas;

use App\Support\Accounts\Books;
use App\Support\Accounts\Posting;
use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;

class BooksCatchUp extends SaasCommand
{
    protected $signature = 'saas:books-catch-up {--days=2 : how far back to look}';
    protected $description = 'Write into the books of every shop what was missed, if anything';

    public function handle(): int
    {
        Tenant::each(fn (Tenant $tenant) => tenancy()->runAs($tenant, fn () => Books::book() && Posting::catchUp(now()->subDays((int) $this->option('days')))));

        return self::SUCCESS;
    }
}
