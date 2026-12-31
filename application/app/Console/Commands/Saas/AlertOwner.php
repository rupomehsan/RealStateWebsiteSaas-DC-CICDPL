<?php

namespace App\Console\Commands\Saas;

use App\Support\Alert;
use Illuminate\Console\Command;

/** For the server's own scripts (backup, health check): php artisan saas:alert "Title" "What happened" */
class AlertOwner extends Command
{
    protected $signature = 'saas:alert {title} {text}';
    protected $description = 'Mail the people who run the platform';

    public function handle(): int
    {
        $this->line(Alert::send($this->argument('title'), $this->argument('text')) ? 'Sent.' : 'Not sent (already told within the hour, or no address).');

        return self::SUCCESS;
    }
}
