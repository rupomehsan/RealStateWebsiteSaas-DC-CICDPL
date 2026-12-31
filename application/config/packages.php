<?php

/*
|--------------------------------------------------------------------------
| Packages: Basic / Medium / Professional
|--------------------------------------------------------------------------
| One admin panel serves all three packages. A package is a second filter on
| top of role permissions: a permission slug is only usable when its module is
| open in the current package (App\Support\CurrentPackage).
|
| Module key = permission slug without its action suffix:
|   blog-category-view -> blog-category, f-a-q-edit -> f-a-q
| Slugs that don't follow that pattern are mapped in 'aliases'.
|
| A module that is not listed anywhere is open only in Professional ('*'),
| so every new module from docs/Command.txt starts as Professional-only.
*/

// Left over from the shop system this project was made from. Closed in every package: menu, page and API.
// The code stays, so a module can be opened again by taking its name out of this list.
$commerce = [
    // products, orders, stock
    'product', 'product-category', 'attribute', 'brand', 'flag', 'product-model', 'unit', 'product-warranty', 'product-question-answer', 'review',
    'order', 'order-exchange', 'order-refund', 'order-return', 'pos', 'delivery-area', 'promo-code', 'customer',
    'product-stock', 'product-supplier', 'supplier-source-type', 'product-purchase-order', 'product-purchase-other-charge', 'product-purchase-quotation',
    'product-warehouse', 'product-warehouse-room', 'product-warehouse-room-carton',
    // customer CRM built on orders (leads are under Inquiries)
    'customer-category', 'customer-source-type', 'customer-contact-history', 'customer-next-contact-date', 'contact-request', 'support-ticket', 'subscribed-user',
    // accounts
    'account-type', 'account-group', 'account-subsidiary-ledger', 'account-transaction', 'accounts-configuration', 'payment-voucher', 'payment-type', 'tax',
    'expense', 'expense-category', 'money-deposit', 'money-transfer', 'customer-payment', 'supplier-payment', 'purchase-payment',
    // referral programme
    'mlm-commission-setting', 'commission-rate', 'mlm-commission', 'passive-income-content', 'mlm-wallet-transaction', 'mlm-withdrawal-request',
    // landing page of a single product
    'at-a-glance-stat', 'combo-price', 'faq-header', 'how-to-get', 'order-form', 'order-guide', 'price-highlight', 'product-detail', 'product-gallery',
    'product-use-benefit', 'trust-strip-item', 'video-bottom-text', 'why-from-us', 'content-management-setting', 'how-it-works-step',
    // configuration nothing here uses
    'sim', 'storage-type', 'device-condition', 'country', 'division', 'district', 'upazila', 'union', 'payment-gateway', 'sms-gateway', 'email-configure',
    'config-setup', 'social-login', 'google-recaptcha', 'email-template', 'sms-template', 'sms-history', 'push-notification', 'promotional-banner', 'side-banner', 'banner',
];

return [

    // Header package select. Only works when APP_ENV=local as well; never enable in production.
    'switcher' => (bool) env('PACKAGE_SWITCHER', false),

    // Package used when no shop plan and no preview decides it
    'default' => env('APP_PACKAGE', 'pro'),

    // Storefront => Inertia page (resources/js/frontend/Pages/Themes)
    'storefronts' => [
        'estate' => 'Themes/Estate/Home',
    ],

    // Upgrade order: a closed module is offered with the first later package that opens it
    'order' => ['basic', 'medium', 'pro'],

    // Plans of the two old apps => the package their shops move to (saas:import-tenant)
    'legacy_plans' => [
        'single' => ['starter' => 'basic', 'growth' => 'basic', 'pro' => 'basic'],
        'multi'  => ['starter' => 'medium', 'growth' => 'medium', 'pro' => 'medium'],
    ],

    // Action suffixes stripped from a permission slug to get its module key
    'actions' => ['view', 'details', 'create', 'edit', 'delete', 'import'],

    // Permission slugs whose module can't be derived from the slug itself
    'aliases' => [
        'role-permission-manage' => 'role',
        'blog-publish'           => 'blog',
        'billing-manage'         => 'billing',
    ],

    // Open in every package
    'common' => [
        'dashboard', 'user', 'role', 'settings', 'billing',
        'property', 'property-type', 'inquiry',
        'hero-section', 'benefit-card', 'testimonial', 'f-a-q', 'about-page', 'terms-and-policy',
    ],

    'packages' => [
        // One agent or a small office: a portfolio of properties
        'basic' => [
            'label'      => 'Basic',
            'storefront' => 'estate',
            'modules'    => [],
            'except'     => $commerce,
        ],
        // A growing agency: its team, projects and own pages
        'medium' => [
            'label'      => 'Medium',
            'storefront' => 'estate',
            'modules'    => ['agent', 'project', 'custom-page'],
            'except'     => $commerce,
        ],
        // A developer or a large agency: everything
        'pro' => [
            'label'      => 'Professional',
            'storefront' => 'estate',
            'modules'    => ['*'],
            'except'     => $commerce,
        ],
    ],
];
