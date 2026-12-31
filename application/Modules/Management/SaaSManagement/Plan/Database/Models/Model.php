<?php

namespace Modules\Management\SaaSManagement\Plan\Database\Models;

use App\Support\SiteContent;
use Illuminate\Database\Eloquent\Model as EloquentModel;

/**
 * Central model (not tenant-scoped).
 */
class Model extends EloquentModel
{
    protected $table = 'plans';
    protected $guarded = [];

    protected $casts = [
        'limits'        => 'array',
        'is_active'     => 'boolean',
        'is_featured'   => 'boolean',
        'tagline'       => 'array',
        'highlights'    => 'array',
        'features'      => 'array',
        'price_monthly' => 'decimal:2',
        'price_yearly'  => 'decimal:2',
        'price_lifetime' => 'decimal:2',
    ];

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    /**
     * Which plans have a feature, as words for the platform's pages: "সব প্ল্যানে" / "on every plan",
     * "Medium ও Professional প্ল্যানে" / "on the Medium and Professional plans", or null when none has it.
     * Read from the plans themselves, so the text stays right when plans are added or changed.
     */
    public static function namesWithFeature(string $feature): ?string
    {
        return self::names(fn ($plan) => (bool) $plan->limit($feature));
    }

    /** The same for the plans of one package (config/packages.php). */
    public static function namesOfPackage(string $package): ?string
    {
        return self::names(fn ($plan) => $plan->package === $package);
    }

    private static function names(callable $which): ?string
    {
        $plans = static::active()->orderBy('sort_order')->get();
        $with  = $plans->filter($which);

        if ($with->isEmpty()) {
            return null;
        }

        return $with->count() === $plans->count()
            ? __('সব প্ল্যানে')
            : trans_choice(':names প্ল্যানে', $with->count(), ['names' => $with->pluck('name')->join(', ', __(' ও '))]);
    }

    /** tagline or highlights in the visitor's language */
    public function words(string $field): ?string
    {
        return SiteContent::inLang($this->{$field});
    }

    /** highlights is one point per line */
    public function points(): array
    {
        return self::lines($this->words('highlights'));
    }

    /**
     * Everything in the package, for its own page.
     * features is [{title: {bn, en}, items: {bn, en}}], items one per line.
     *
     * @return array<int, array{title: ?string, items: string[]}>
     */
    public function featureGroups(): array
    {
        return collect($this->features ?? [])
            ->map(fn ($group) => ['title' => SiteContent::inLang($group['title'] ?? null), 'items' => self::lines(SiteContent::inLang($group['items'] ?? null))])
            ->filter(fn ($group) => $group['items'])->values()->all();
    }

    private static function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", (string) $text))));
    }

    /** Months a yearly payment saves on every plan ("২ মাস ফ্রি"); 0 when some plan saves less than one. */
    public static function freeMonths(iterable $plans): int
    {
        $months = collect($plans)->filter(fn ($p) => $p->price_monthly > 0)
            ->map(fn ($p) => (int) floor(round(12 - $p->price_yearly / $p->price_monthly, 4)));

        return max(0, (int) $months->min());
    }

    /** Lifetime is on offer only when the plan has a price for it. */
    public function sells(string $cycle): bool
    {
        return $cycle !== 'lifetime' || (float) $this->price_lifetime > 0;
    }

    /** A single limit; null means unlimited / not set. */
    public function limit(string $key): mixed
    {
        return $this->limits[$key] ?? null;
    }
}
