<?php

/*
|--------------------------------------------------------------------------
| PaymentPoint — Primary Payment Gateway Configuration
|--------------------------------------------------------------------------
|
| SwiftSub uses PaymentPoint as its PRIMARY payment gateway for automated
| wallet funding. Two integration surfaces exist:
|
|   1. Dedicated Virtual Accounts (DVA) — created per user on registration
|      or KYC tier upgrade. Inbound bank transfers are settled through the
|      webhook (POST /webhook/paymentpoint).
|
|   2. Card checkout — a pending deposit is initialised with PaymentPoint
|      and completed by webhook when the charge succeeds.
|
*/

return [

    'base_url' => env('PAYMENTPOINT_BASE_URL', 'https://api.paymentpoint.co'),

    // Bearer token + api-key headers used by the Virtual Account service.
    'api_key'    => env('PAYMENTPOINT_API_KEY'),
    'secret_key' => env('PAYMENTPOINT_SECRET_KEY'),

    // Business identifier sent with virtual account creation requests.
    'business_id' => env('PAYMENTPOINT_BUSINESS_ID'),

    // Preferred bank pool for dedicated virtual account allocation.
    'bank_codes' => array_filter(explode(',', (string) env('PAYMENTPOINT_BANK_CODES', '20946,20897'))),

    /*
     | HMAC secret used to verify inbound webhook signatures.
     | Compared using hash_equals() — never loose comparison.
     */
    'webhook_secret' => env('PAYMENTPOINT_WEBHOOK_SECRET'),

    /*
     | When true (no live keys configured), PaymentPointService runs in
     | sandbox mode: virtual accounts & card checkouts are simulated with
     | deterministic data and webhooks can be replayed locally via
     | `php artisan paymentpoint:simulate-deposit`.
     */
    'sandbox' => env('PAYMENTPOINT_SANDBOX', true) && ! env('PAYMENTPOINT_API_KEY'),

    'timeouts' => [
        'connect' => 5,
        'request' => 20,
    ],
];
