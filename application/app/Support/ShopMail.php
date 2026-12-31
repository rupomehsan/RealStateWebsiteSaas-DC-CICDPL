<?php

namespace App\Support;

use Closure;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Mail of the current shop (orders, customer accounts).
 *
 * Through the shop's own SMTP account when the owner has filled one in (Site Settings → SMTP), otherwise through the
 * platform's account, with the shop's name as sender. If the shop's own account fails, the platform's is used, so an
 * order mail is never lost to a wrong password.
 */
class ShopMail
{
    /** What the settings of a new shop used to hold: an example, not an account */
    private const SAMPLES = ['smtp.mailserver.com', 'your-email@example.com', 'yourpassword', 'no-reply@example.com', 'Your Application Name'];

    /** @param Closure $send sends the mail with the Mail facade */
    public static function send(Closure $send, ?string $replyTo = null): void
    {
        self::manager();                       // first use: this puts the platform's account in the config
        $before = config('mail');
        $common = ['mail.reply_to' => self::email($replyTo) ? ['address' => $replyTo, 'name' => self::name()] : null];

        try {
            if ($own = self::ownAccount()) {
                try {
                    self::apply($own + $common);
                    $send();

                    return;
                } catch (\Throwable $e) {
                    Log::warning('The mail account of the shop failed, using the platform account: ' . $e->getMessage(), ['tenant_id' => tenancy()->id()]);
                    config(['mail' => $before]);
                }
            }

            self::apply(['mail.from.name' => self::name()] + $common);
            $send();
        } finally {
            self::apply(['mail' => $before]);
        }
    }

    /** Laravel's mail config from the shop's own settings, or null when they are empty or still the example. */
    public static function ownAccount(): ?array
    {
        $host = self::setting('mail_host');
        $user = self::setting('mail_username');
        $pass = self::setting('mail_password');
        if (!$host || !$user || !$pass || !str_contains($host, '.')) {
            return null;
        }

        $from = self::setting('mail_from_address');
        $port = (int) self::setting('mail_port') ?: 587;

        return [
            'mail.default'                 => 'smtp',
            'mail.mailers.smtp.url'        => null,
            'mail.mailers.smtp.host'       => $host,
            'mail.mailers.smtp.port'       => $port,
            'mail.mailers.smtp.encryption' => $port === 465 ? 'ssl' : (self::setting('mail_encryption') ?: 'tls'),
            'mail.mailers.smtp.username'   => $user,
            'mail.mailers.smtp.password'   => $pass,
            'mail.mailers.smtp.timeout'    => 15,
            'mail.from.address'            => self::email($from) ?? self::email($user) ?? config('mail.from.address'),
            'mail.from.name'               => self::setting('mail_from_name') ?: self::name(),
        ];
    }

    /** Where the shop's own notices go: the e-mail in Site Settings, else the owner's. */
    public static function ownerAddress(): ?string
    {
        return self::email(get_website_setting('email')) ?? self::email(tenancy()->get()?->owner_email);
    }

    public static function name(): string
    {
        return (string) (get_website_setting('site_name') ?: tenancy()->get()?->name ?: config('mail.from.name'));
    }

    private static function setting(string $key): ?string
    {
        $value = trim((string) get_website_setting($key));

        return $value === '' || in_array($value, self::SAMPLES, true) ? null : $value;
    }

    private static function email(?string $value): ?string
    {
        $value = trim((string) $value);

        return filter_var($value, FILTER_VALIDATE_EMAIL) && !preg_match('/@example\.(com|org|net)$/i', $value) ? $value : null;
    }

    private static function apply(array $config): void
    {
        config($config);
        self::manager()?->forgetMailers();      // the next mail opens a connection with these settings
    }

    /** Null while a test has put a fake in its place */
    private static function manager(): ?MailManager
    {
        $manager = Mail::getFacadeRoot();

        return is_object($manager) && get_class($manager) === MailManager::class ? $manager : null;
    }
}
