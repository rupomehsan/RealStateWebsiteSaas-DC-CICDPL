<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\Mail\SaasNoticeMail;
use Throwable;

/**
 * Tells the people who run the platform that something broke. One mail an hour for the same thing and
 * at most 10 a day, so a broken page cannot flood a mailbox. Never throws: it runs while something else is failing.
 */
class Alert
{
    private const PER_DAY = 10;

    public static function error(Throwable $e): void
    {
        if (!app()->isProduction() || ($e instanceof \ErrorException && str_contains($e->getMessage(), 'psysh'))) {
            return;
        }
        // the text of a query holds customers' data: only what the database said about it
        $what = $e instanceof QueryException ? ($e->getPrevious()?->getMessage() ?? 'Query failed') : $e->getMessage();
        $shop = tenancy()->check() ? tenant()->slug : '-';
        $at   = str_replace(base_path() . '/', '', $e->getFile()) . ':' . $e->getLine();

        self::send('Error on the site', class_basename($e) . ': ' . mb_strimwidth($what, 0, 300, '…') . "\nShop: $shop\nPage: " . (app()->runningInConsole() ? 'background job' : request()->method() . ' /' . request()->path()) . "\nAt: $at", $at);
    }

    public static function send(string $title, string $text, ?string $same = null): bool
    {
        try {
            if (!Cache::add('alert:' . md5($same ?? $title), 1, 3600)) {
                return false;
            }
            $day = 'alert:count:' . now()->format('Ymd');
            Cache::add($day, 0, 86400);
            if (Cache::increment($day) > self::PER_DAY) {
                return false;
            }
            $to = config('tenancy.alert_email') ?: DB::table('platform_admins')->pluck('email')->all();
            if (!$to) {
                return false;
            }
            // after the visitor has their answer: a slow mail server must not keep them waiting
            $mail = fn () => rescue(fn () => Mail::to($to)->send(new SaasNoticeMail($title, $text)), report: false);
            app()->runningInConsole() ? $mail() : app()->terminating($mail);

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
