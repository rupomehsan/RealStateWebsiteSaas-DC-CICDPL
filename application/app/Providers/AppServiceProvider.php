<?php

namespace App\Providers;

use App\Support\PlatformSettings;
use App\Tenancy\TenantManager;
use Illuminate\Pagination\Paginator;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Queue as BaseQueue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;
use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One "current shop" per request / per job
        $this->app->singleton(TenantManager::class);

        $this->usePlatformMail();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrap();

        $this->registerTenantAwareQueue();

        $fromEnv = config('mail');

        // A worker lives for hours: every job starts with the settings of now
        Queue::before(function (JobProcessing $event) use ($fromEnv) {
            if ($event->connectionName !== 'sync') {
                config(['mail' => $fromEnv]);
                $this->app->forgetInstance('mail.manager');
                Mail::clearResolvedInstance('mail.manager');
            }
        });
    }

    /**
     * E-mail goes out through the SMTP account saved under Admin → Settings, .env otherwise.
     * Read when the first mail is sent, so pages without mail pay nothing. A shop that has set
     * its own account for this request (order mails) keeps it.
     */
    private function usePlatformMail(): void
    {
        $fromEnv = config('mail');

        $this->app->afterResolving('mail.manager', function () use ($fromEnv) {
            if (config('mail') === $fromEnv && ($own = PlatformSettings::mailConfig())) {
                config($own);
            }
        });
    }

    /**
     * Every queued job remembers the shop it was dispatched from, and runs
     * inside that shop again — on a worker or on the sync driver alike.
     */
    private function registerTenantAwareQueue(): void
    {
        BaseQueue::createPayloadUsing(function () {
            $tenancy = $this->app->make(TenantManager::class);

            return [
                'tenant_id'      => $tenancy->id(),
                'tenant_central' => $tenancy->isCentral(),
            ];
        });

        Queue::before(function (JobProcessing $event) {
            $payload = $event->job->payload();
            $tenant  = !empty($payload['tenant_id']) ? Tenant::find($payload['tenant_id']) : null;

            $this->app->make(TenantManager::class)->push($tenant, (bool) ($payload['tenant_central'] ?? false));
        });

        // Alert on failed jobs (provisioning, mails…), with the shop in the log context
        Queue::failing(function (\Illuminate\Queue\Events\JobFailed $event) {
            $context = ['job' => $event->job->resolveName(), 'tenant_id' => $event->job->payload()['tenant_id'] ?? null, 'error' => $event->exception->getMessage()];
            \Illuminate\Support\Facades\Log::critical('Queued job failed', $context);

            if ($to = config('tenancy.alert_email')) {
                try {
                    \Illuminate\Support\Facades\Mail::to($to)->send(new \Modules\Mail\SaasNoticeMail('Job failed: ' . $context['job'], json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        });

        $restore = fn () => $this->app->make(TenantManager::class)->pop();
        Queue::after($restore);
        Queue::exceptionOccurred($restore);
    }
}
