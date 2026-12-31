<?php

namespace App\Support;

/**
 * The look of every e-mail the platform sends (signup code, welcome, billing notices), chosen
 * under Admin → Settings → E-mail design. A mail only says what is in it, as these blocks:
 *
 *   heading, lines[], code, rows[[label, value]], actions[[text, url]], after[]
 *
 * and resources/views/emails/designs/{key}.blade.php draws them.
 */
class EmailDesign
{
    public const DESIGNS = [
        'classic'  => ['name' => 'Classic', 'color' => '#0f766e'],
        'modern'   => ['name' => 'Modern', 'color' => '#4f46e5'],
        'minimal'  => ['name' => 'Minimal', 'color' => '#111827'],
        'dark'     => ['name' => 'Dark', 'color' => '#e0b252'],
        'boutique' => ['name' => 'Boutique', 'color' => '#8a1538'],
    ];
    /** The language of every e-mail; the first one is used until the platform owner chooses */
    public const LANGUAGES = ['en', 'bn'];
    public const SAMPLES = ['welcome', 'code', 'notice'];

    /** @return array{design: string, color: ?string, send_password: bool, language: string} */
    public static function settings(): array
    {
        $own = PlatformSettings::get('email');

        return [
            'design'        => isset(self::DESIGNS[$own['design'] ?? '']) ? $own['design'] : 'classic',
            'color'         => $own['color'] ?? null,
            'send_password' => (bool) ($own['send_password'] ?? true),
            'language'      => in_array($own['language'] ?? null, self::LANGUAGES, true) ? $own['language'] : self::LANGUAGES[0],
        ];
    }

    public static function language(): string
    {
        return self::settings()['language'];
    }

    /** A sentence for a mail, in the mail's language: a Bangla text key with its values, or plain text as it is. */
    public static function text(string|array $text): string
    {
        return is_array($text) ? __($text[0], array_map(fn ($v) => (string) $v, $text[1] ?? [])) : $text;
    }

    public static function view(?string $design = null): string
    {
        return 'emails.designs.' . ($design ?? self::settings()['design']);
    }

    /** What the design's view needs. $design and $color: only for a preview of something not saved yet. */
    public static function data(array $blocks, ?string $design = null, ?string $color = null): array
    {
        $saved  = self::settings();
        $color  = $design ? $color : $saved['color'];
        $accent = $color ?: self::DESIGNS[$design ?? $saved['design']]['color'];

        return [
            'blocks'   => $blocks + ['heading' => '', 'lines' => [], 'code' => null, 'rows' => [], 'actions' => [], 'after' => []],
            'brand'    => SiteContent::name(),
            'accent'   => $accent,
            'onAccent' => self::isLight($accent) ? '#111827' : '#ffffff',
        ];
    }

    private static function isLight(string $hex): bool
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

        return ($r * 299 + $g * 587 + $b * 114) / 1000 > 150;
    }

    /** Blocks of a made-up mail, for the previews and the sample mail. */
    public static function sample(string $type): array
    {
        return match ($type) {
            'code'   => \Modules\Mail\OTPSendMail::blocks('482913'),
            'notice' => \Modules\Mail\SaasNoticeMail::blocks(self::text(['ফ্রি ট্রায়ালের আর :days দিন বাকি', ['days' => 3]]), self::text([':shop: ট্রায়াল শেষ হলে ওয়েবসাইট সাময়িকভাবে বন্ধ হয়ে যাবে। চালু রাখতে প্ল্যান বেছে পেমেন্ট করুন।', ['shop' => 'Demo Shop']]), 'https://example.com', __('বিলিং পেজ খুলুন')),
            default  => \Modules\Mail\WelcomeMerchantMail::blocks([
                'name' => 'Demo Shop', 'plan' => 'Professional', 'shopUrl' => 'https://demo-shop.example.com', 'adminUrl' => 'https://demo-shop.example.com/login',
                'email' => 'owner@example.com', 'password' => self::settings()['send_password'] ? 'example-password' : null, 'trialEnds' => now()->addDays(14),
            ]),
        };
    }
}
