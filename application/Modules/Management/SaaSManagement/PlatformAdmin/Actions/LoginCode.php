<?php

namespace Modules\Management\SaaSManagement\PlatformAdmin\Actions;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Modules\Mail\SaasNoticeMail;
use Modules\Management\SaaSManagement\PlatformAdmin\Database\Models\Model as PlatformAdmin;

/** The 6-digit code of the platform admin's second login step: 10 minutes, 5 tries, one use, kept as a hash. */
class LoginCode
{
    private const MINUTES = 10;
    private const TRIES   = 5;

    public static function send(PlatformAdmin $admin)
    {
        $code = (string) random_int(100000, 999999);

        try {
            Mail::to($admin->email)->send(new SaasNoticeMail('Your login code', "$code\nIt works for " . self::MINUTES . " minutes. If you did not try to log in, change your password."));
        } catch (\Throwable $e) {
            report($e);

            return messageResponse('The e-mail could not be sent. Try again later.', [], 503, 'error');
        }
        Cache::put(self::key($admin), self::hash($code), now()->addMinutes(self::MINUTES));
        Cache::put(self::key($admin) . ':tries', 0, now()->addMinutes(self::MINUTES));

        return messageResponse('A code has been sent', ['code_sent' => true]);
    }

    public static function matches(PlatformAdmin $admin, string $code): bool
    {
        $held = Cache::get(self::key($admin));
        if (!$held || Cache::increment(self::key($admin) . ':tries') > self::TRIES || !hash_equals($held, self::hash(trim($code)))) {
            return false;
        }
        Cache::forget(self::key($admin));

        return true;
    }

    private static function key(PlatformAdmin $admin): string
    {
        return 'platform-login-code:' . $admin->id;
    }

    private static function hash(string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }
}
