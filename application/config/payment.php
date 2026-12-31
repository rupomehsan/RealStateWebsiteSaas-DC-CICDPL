<?php

/*
|--------------------------------------------------------------------------
| Online payment for SaaS subscriptions
|--------------------------------------------------------------------------
| Leave SAAS_PAYMENT_GATEWAY empty to use manual bKash/Nagad TrxID only.
| SSLCommerz sandbox credentials: https://developer.sslcommerz.com/registration/
*/

return [
    'gateway' => env('SAAS_PAYMENT_GATEWAY'),            // "sslcommerz" or empty

    // Numbers shops send money to. Admin → Settings → Payments wins over these.
    'manual' => [
        'bkash'  => env('SAAS_BKASH_NUMBER'),
        'nagad'  => env('SAAS_NAGAD_NUMBER'),
        'rocket' => env('SAAS_ROCKET_NUMBER'),
    ],

    'sslcommerz' => [
        'store_id'       => env('SSLCOMMERZ_STORE_ID'),
        'store_password' => env('SSLCOMMERZ_STORE_PASSWORD'),
        'sandbox'        => (bool) env('SSLCOMMERZ_SANDBOX', true),
        'sandbox_url'    => 'https://sandbox.sslcommerz.com',
        'live_url'       => 'https://securepay.sslcommerz.com',
    ],
];
