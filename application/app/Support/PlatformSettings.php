<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * How the platform sends e-mail and gets paid, managed under Admin → Settings.
 * What is saved there wins over .env. It holds passwords, so the database and the
 * cache only ever see the encrypted text, and no API answer contains a password.
 */
class PlatformSettings
{
    public const METHODS = ['bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket'];
    private const CACHE = 'platform:settings';

    public static function get(string $name): array
    {
        try {
            $rows = Cache::rememberForever(self::CACHE, fn () => DB::table('platform_settings')->pluck('value', 'name')->all());

            return isset($rows[$name]) ? json_decode(Crypt::decryptString($rows[$name]), true) : [];
        } catch (QueryException|DecryptException $e) {
            report($e);                                  // before its migration, or saved with another APP_KEY

            return [];
        }
    }

    public static function put(string $name, array $value): void
    {
        DB::table('platform_settings')->updateOrInsert(['name' => $name], [
            'value' => Crypt::encryptString(json_encode($value, JSON_UNESCAPED_UNICODE)), 'updated_at' => now(),
        ]);
        Cache::forget(self::CACHE);
    }

    /** Laravel's mail config from the saved SMTP account, or null while .env is in use. */
    public static function mailConfig(): ?array
    {
        $own = self::get('mail');
        if (empty($own['host'])) {
            return null;
        }

        return [
            'mail.default'                 => 'smtp',
            'mail.mailers.smtp.url'        => null,
            'mail.mailers.smtp.host'       => $own['host'],
            'mail.mailers.smtp.port'       => $own['port'],
            'mail.mailers.smtp.encryption' => $own['encryption'] === 'none' ? null : $own['encryption'],
            'mail.mailers.smtp.username'   => ($own['username'] ?? null) ?: null,
            'mail.mailers.smtp.password'   => ($own['password'] ?? null) ?: null,
            'mail.mailers.smtp.timeout'    => 15,
            'mail.from.address'            => $own['from_address'],
            'mail.from.name'               => SiteContent::name(),
        ];
    }

    /**
     * What a shop owner sees on the billing page.
     *
     * @return array{methods: array<int, array{key: string, label: string, number: string, type: string}>, bank: ?string, note: ?string}
     */
    public static function manualPayment(): array
    {
        $own     = self::get('payment');
        $methods = [];
        foreach (self::METHODS as $key => $label) {
            $number = $own ? ($own[$key] ?? null) : config("payment.manual.$key");
            if (filled($number)) {
                $methods[] = ['key' => $key, 'label' => $label, 'number' => $number, 'type' => ($own["{$key}_type"] ?? null) ?: 'personal'];
            }
        }

        return ['methods' => $methods, 'bank' => $own['bank'] ?? null, 'note' => $own['note'] ?? null];
    }

    /** SSLCommerz account: ['gateway' => 'sslcommerz'|null, 'sslcommerz' => [...]] in the shape of config/payment.php */
    public static function gateway(): array
    {
        $own = self::get('payment');
        if (!$own) {
            return ['gateway' => config('payment.gateway'), 'sslcommerz' => config('payment.sslcommerz')];
        }

        return [
            'gateway'    => ($own['online'] ?? false) ? 'sslcommerz' : null,
            'sslcommerz' => ['store_id' => $own['store_id'] ?? null, 'store_password' => $own['store_password'] ?? null, 'sandbox' => (bool) ($own['sandbox'] ?? true)]
                + config('payment.sslcommerz'),
        ];
    }
}
