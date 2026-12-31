<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Modules\Management\SaaSManagement\SiteContent\Database\Models\Model as Row;

/**
 * Content of the platform's own site (marketing home, policies, help, signup), managed by the
 * platform owner under Admin → Website.
 *
 * The site ships with a text for everything: Bangla in the views, English in lang/en.json, the
 * lists in config/site_content.php. The database holds only what the owner changed, and wins.
 * Clearing a changed text brings the original back.
 */
class SiteContent
{
    public const PAGES = ['terms', 'privacy', 'refund', 'help'];
    public const BRAND = ['name', 'full_name', 'email', 'phone', 'whatsapp', 'facebook', 'address_bn', 'address_en', 'hours_bn', 'hours_en'];
    private const CACHE = 'platform:site-content';

    /** name => ['value' => …, 'updated_at' => …] */
    private static function rows(): array
    {
        try {
            return Cache::rememberForever(self::CACHE, fn () => Row::all()
                ->mapWithKeys(fn ($row) => [$row->name => ['value' => $row->value, 'updated_at' => $row->updated_at?->toIso8601String()]])->all());
        } catch (QueryException $e) {
            report($e);                                  // e.g. new code is live a moment before its migration

            return [];
        }
    }

    public static function get(string $name): array
    {
        return self::rows()[$name]['value'] ?? [];
    }

    public static function updatedAt(string $name): ?string
    {
        return self::rows()[$name]['updated_at'] ?? null;
    }

    /** An empty value removes the owner's version: the original is used again. */
    public static function put(string $name, array $value): void
    {
        $value ? Row::updateOrCreate(['name' => $name], ['value' => $value]) : Row::where('name', $name)->delete();
        Cache::forget(self::CACHE);
    }

    /** A text of the site in the visitor's language. $key is the original Bangla sentence, ":name" parts come from $params. */
    public static function text(string $key, array $params = []): string
    {
        $own = self::get('texts')[$key][self::lang()] ?? null;

        return filled($own) ? self::fill($own, $params) : __($key, $params);
    }

    /** The name shown on the platform's own pages. */
    public static function name(): string
    {
        return self::get('brand')['name'] ?? config('site_content.brand.name');
    }

    /** What the short name stands for. Goes with the original name only: a new name does not keep the old meaning. */
    public static function fullName(): ?string
    {
        $brand = self::get('brand');

        return $brand['full_name'] ?? (isset($brand['name']) ? null : config('site_content.brand.full_name'));
    }

    /** The name for a browser tab: the shop's own inside a shop, otherwise the platform's. */
    public static function siteName(): string
    {
        return tenancy()->get()?->name ?: self::name();
    }

    /** The first words of every text: what the seeder stores, and what an emptied text goes back to. */
    public static function defaultTexts(): array
    {
        return collect(config('site_content.groups'))->pluck('keys')->flatten()
            ->mapWithKeys(fn ($key) => [$key => ['bn' => $key, 'en' => trans($key, [], 'en')]])->all();
    }

    /** Contact details in the visitor's language; a missing one is null. */
    public static function contact(): array
    {
        $brand = self::get('brand');

        return [
            'email'    => $brand['email'] ?? null,
            'phone'    => $brand['phone'] ?? null,
            'whatsapp' => $brand['whatsapp'] ?? null,
            'facebook' => $brand['facebook'] ?? null,
            'address'  => self::inLang(['bn' => $brand['address_bn'] ?? null, 'en' => $brand['address_en'] ?? null]),
            'hours'    => self::inLang(['bn' => $brand['hours_bn'] ?? null, 'en' => $brand['hours_en'] ?? null]),
        ];
    }

    /**
     * Questions and answers. One that needs a value we do not have (":plans" while no plan
     * offers an own domain) is left out.
     *
     * @return array<int, array{q: string, a: string}>
     */
    public static function faq(array $params): array
    {
        $list = [];
        foreach (self::get('faq') ?: self::defaultFaq() as $item) {
            $q = self::inLang($item['q']);
            $a = self::inLang($item['a']);
            foreach ($params as $name => $value) {
                if ($value === null && str_contains($q . $a, ':' . $name)) {
                    continue 2;
                }
            }
            $list[] = ['q' => self::fill($q, $params), 'a' => self::fill($a, $params)];
        }

        return $list;
    }

    public static function defaultFaq(): array
    {
        $both = fn (string $key) => ['bn' => $key, 'en' => trans($key, [], 'en')];

        return array_map(fn ($item) => ['q' => $both($item[0]), 'a' => $both($item[1])], config('site_content.faq'));
    }

    /** The owner's version of a policy or help page (HTML), or null while the original is in use. */
    public static function page(string $page, array $params): ?string
    {
        $html = self::inLang(self::get('page.' . $page));

        return $html === null ? null : self::fill($html, array_map(fn ($v) => e($v), $params));
    }

    /** The original page as HTML; ":grace_days" and the like stay as they are, for the editor. */
    public static function defaultPage(string $page, string $lang): string
    {
        $tokens = collect(self::pageParams())->map(fn ($value, $name) => ':' . $name)->all();
        $before = app()->getLocale();
        app()->setLocale($lang);
        try {
            return trim(view(self::pageView($page, $lang), $tokens + ['page' => $page])->renderSections()['content']);
        } finally {
            app()->setLocale($before);
        }
    }

    public static function pageView(string $page, string $lang): string
    {
        return ($lang === 'en' ? 'saas.legal.en.' : 'saas.legal.') . $page;
    }

    /** Values a policy or help page can use, written as ":name" in the owner's version. */
    public static function pageParams(?string $domainPlans = null): array
    {
        return [
            'app'          => self::name(),
            'grace_days'   => config('tenancy.grace_days'),
            'purge_days'   => config('tenancy.purge_after_days'),
            'domain_plans' => $domainPlans,
        ] + self::contact();
    }

    /** Signup page (Vue): its texts per language, the owner's changes included. */
    public static function signupTexts(): array
    {
        $own  = self::get('texts');
        $keys = config('site_content.groups.signup.keys');

        return [
            'en' => collect($keys)->mapWithKeys(fn ($key) => [$key => $own[$key]['en'] ?? trans($key, [], 'en')])->all(),
            'bn' => collect($keys)->filter(fn ($key) => isset($own[$key]['bn']))->mapWithKeys(fn ($key) => [$key => $own[$key]['bn']])->all(),
        ];
    }

    /** ['bn' => …, 'en' => …] → the visitor's language, or the other one when that is empty. */
    public static function inLang(?array $words): ?string
    {
        $other = self::lang() === 'en' ? 'bn' : 'en';

        return ($words[self::lang()] ?? null) ?: ($words[$other] ?? null) ?: null;
    }

    private static function lang(): string
    {
        return app()->getLocale() === 'en' ? 'en' : 'bn';
    }

    private static function fill(string $text, array $params): string
    {
        return strtr($text, collect($params)->mapWithKeys(fn ($value, $name) => [':' . $name => (string) $value])->all());
    }
}
