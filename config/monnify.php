<?php

return [
    'base_url' => env('MONNIFY_BASE_URL', 'https://api.monnify.com'),
    'api_key' => env('MONNIFY_API_KEY'),
    'secret_key' => env('MONNIFY_SECRET_KEY'),
    'contract_code' => env('MONNIFY_CONTRACT_CODE'),
    'wallet_account_number' => env('MONNIFY_WALLET_ACCOUNT_NUMBER') ?: env('MONNIFY_SOURCE_ACCOUNT'),
    'webhook_secret' => env('MONNIFY_WEBHOOK_SECRET'),
    'bank_codes' => array_filter(explode(',', (string) env('MONNIFY_BANK_CODES', ''))),
    'sandbox' => env('MONNIFY_SANDBOX', true) && ! env('MONNIFY_API_KEY'),
];
