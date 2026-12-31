<?php

$base = env('TENANCY_BASE_DOMAIN', 'localhost');

return [

    /*
    |--------------------------------------------------------------------------
    | Base domain
    |--------------------------------------------------------------------------
    | Every shop lives at {slug}.{base_domain}. Locally use "localhost":
    | Chrome/Edge resolve *.localhost to 127.0.0.1, so http://demo.localhost:8000
    | works without editing the hosts file.
    */
    'base_domain' => $base,

    /*
    |--------------------------------------------------------------------------
    | Central domains
    |--------------------------------------------------------------------------
    | Hosts that belong to the platform itself (marketing, signup, platform
    | admin). No shop is resolved on these hosts.
    */
    'central_domains' => array_values(array_filter(array_map('trim', explode(',',
        env('TENANCY_CENTRAL_DOMAINS', implode(',', [$base, 'www.' . $base, 'platform.' . $base, '127.0.0.1']))
    )))),

    // Platform's own site (landing, signup, payment IPN). Set it when the base
    // domain itself runs something else, e.g. https://app.example.com
    'central_url' => env('TENANCY_CENTRAL_URL'),

    // Host of the platform owner's login, admin panel and API. By default the main site
    // itself: {base}/ is the landing page, {base}/login and {base}/admin are the owner's.
    'platform_domain' => env('TENANCY_PLATFORM_DOMAIN', parse_url((string) env('TENANCY_CENTRAL_URL'), PHP_URL_HOST) ?: $base),

    // First platform owner, created by the seeder (required outside local development)
    'platform_admin' => [
        'email'    => env('PLATFORM_ADMIN_EMAIL'),
        'password' => env('PLATFORM_ADMIN_PASSWORD'),
    ],

    // Used later for custom-domain verification (phase 7)
    'server_ip'    => env('TENANCY_SERVER_IP'),
    'cname_target' => 'shops.' . $base,
    // TXT record name prefix for custom-domain verification: _{prefix}-verify.example.com
    'verify_prefix' => env('TENANCY_VERIFY_PREFIX', 'saas'),

    // Nobody may register these as a shop sub-domain
    // plus TENANCY_RESERVED_SLUGS (comma list) for sub-domains already used on the server, e.g. ecom,myvocab
    'reserved_slugs' => array_values(array_unique(array_merge([
        'www', 'admin', 'api', 'app', 'platform', 'billing', 'mail', 'help',
        'support', 'status', 'cdn', 'static', 'shops', 'assets', 'storage',
    ], array_filter(array_map('trim', explode(',', (string) env('TENANCY_RESERVED_SLUGS', ''))))))),

    'trial_days'       => 14,
    'grace_days'       => 7,
    'purge_after_days' => 90,

    // Public order form: orders per minute per shop + visitor IP
    'orders_per_minute' => (int) env('TENANCY_ORDERS_PER_MINUTE', 5),

    // Who gets an e-mail when a queued job fails (empty = log only)
    'alert_email' => env('SAAS_ALERT_EMAIL'),

    // Minutes a host → tenant lookup is cached
    'host_cache_minutes' => 10,

    /*
    |--------------------------------------------------------------------------
    | Global seeders
    |--------------------------------------------------------------------------
    | Platform-wide data, seeded once (not per shop).
    */
    'global_seeders' => [
        \Modules\Management\UserManagement\Role\Database\Seeders\PermissionSeeder::class,
        \Modules\Management\SaaSManagement\Plan\Database\Seeders\Seeder::class,
        \Modules\Management\SaaSManagement\SiteContent\Database\Seeders\Seeder::class,
        \Modules\Management\SaaSManagement\PlatformAdmin\Database\Seeders\Seeder::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Demo seeders (local demo shops only — never for real signups)
    |--------------------------------------------------------------------------
    | Roles plus demo accounts with known passwords (superadmin@gmail.com…).
    | Signup creates its own Owner / Manager / Staff roles and owner user.
    */
    'demo_seeders' => [
        \Modules\Management\UserManagement\Role\Database\Seeders\Seeder::class,
        \Modules\Management\UserManagement\User\Database\Seeders\Seeder::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Provision seeders
    |--------------------------------------------------------------------------
    | What every new shop gets: "common" plus the list of its package
    | (App\Tenancy\PackageContent). Only what a shop needs to work: settings,
    | delivery areas, section switches, districts. A new shop starts EMPTY, so
    | never put products, texts or pictures here; those are sample_seeders.
    | They run inside runAs($tenant), so tenant_id is filled in automatically.
    |
    | A shop that changes package gets the new list too, for empty tables only;
    | that check reads each seeder's public static $model.
    */
    'provision_seeders' => [
        'common' => [
            \Modules\Management\SettingManagement\WebsiteSettings\Database\Seeders\Seeder::class,
        ],
        'basic' => [],
        'medium' => [],
        'pro' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Sample seeders
    |--------------------------------------------------------------------------
    | Example properties and texts per package, for our own demo websites only
    | (DatabaseSeeder, saas:refresh-sample). Types, agents and projects before properties.
    */
    'sample_seeders' => [
        'basic' => [
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\HeroSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\BenefitSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\TestimonialSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\FaqSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\AboutSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\TypeSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\PropertySeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\InquirySeeder::class,
        ],
        'medium' => [
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\HeroSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\BenefitSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\TestimonialSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\FaqSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\AboutSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\TypeSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\AgentSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\ProjectSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\PropertySeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\InquirySeeder::class,
        ],
        'pro' => [
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\HeroSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\BenefitSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\TestimonialSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\FaqSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\AboutSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\TypeSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\AgentSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\ProjectSeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\PropertySeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\InquirySeeder::class,
            \Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate\BlogSeeder::class,
        ],
    ],

    // Public demo shop of each package, linked from the marketing page
    'demo_shops' => [
        'basic'  => 'demo-basic',
        'medium' => 'demo-medium',
        'pro'    => 'demo-pro',
    ],
];
