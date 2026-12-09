<?php

return [
    /*
    |--------------------------------------------------------------------------
    | WhatsApp Cloud API (Meta)
    |--------------------------------------------------------------------------
    | Used by WhatsAppNotifier for transaction notifications + admin alerts.
    | Shared hosting: admin alerts are SYNCHRONOUS, customer messages QUEUED
    | via cron-triggered queue:work --stop-when-empty every minute.
    */
    'admin_email' => env('ADMIN_EMAIL', env('MAIL_FROM_ADDRESS', 'abdullahimuhideen66@gmail.com')),

    'whatsapp' => [
        'enabled' => env('WHATSAPP_ENABLED', false),
        // Cloud API
        'token' => env('WHATSAPP_CLOUD_TOKEN', env('WHATSAPP_TOKEN', '')),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID', ''),
        'api_version' => env('WHATSAPP_API_VERSION', 'v20.0'),
        // Admin alert recipient (E.164 without + or with +, both handled)
        'admin_number' => env('WHATSAPP_ADMIN_NUMBER', env('WHATSAPP_NUMBER', '')),
        // Optional: template names if using approved templates (else plain text)
        'use_templates' => env('WHATSAPP_USE_TEMPLATES', false),
        // LLM friendly tone (optional, queued, fallback to static)
        'llm_enabled' => env('WHATSAPP_LLM_ENABLED', false),
        'llm_api_key' => env('OPENAI_API_KEY', env('LLM_API_KEY', '')),
        'llm_model' => env('LLM_MODEL', 'gpt-4o-mini'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Transaction Notifications
    |--------------------------------------------------------------------------
    */
    'notifications' => [
        // When true, customer WhatsApp messages are dispatched (requires whatsapp.enabled)
        'customer_whatsapp' => env('NOTIFY_CUSTOMER_WHATSAPP', true),
        // Email notifications (future, but infra ready)
        'customer_email' => env('NOTIFY_CUSTOMER_EMAIL', false),
        // Deposit arrival notification
        'deposit_whatsapp' => env('NOTIFY_DEPOSIT_WHATSAPP', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhooks (API v2)
    |--------------------------------------------------------------------------
    | Outgoing webhooks to reseller endpoints.
    */
    'webhooks' => [
        'enabled' => env('WEBHOOKS_ENABLED', true),
        'timeout_seconds' => env('WEBHOOK_TIMEOUT', 10),
        'retry_attempts' => env('WEBHOOK_RETRY_ATTEMPTS', 3),
        // Backoff in seconds: 1min, 5min, 15min — matches cPanel 1-min cron
        'retry_backoff' => [60, 300, 900],
        'max_consecutive_failures' => env('WEBHOOK_MAX_FAILURES', 3),
        'signing_secret' => env('WEBHOOK_SIGNING_SECRET', env('APP_KEY')),
    ],

    /*
    |--------------------------------------------------------------------------
    | API v2
    |--------------------------------------------------------------------------
    */
    'api_v2' => [
        'enabled' => env('API_V2_ENABLED', true),
        // Sandbox mode flag for entire API v2 (per-key is_sandbox overrides)
        'sandbox_enabled' => env('API_V2_SANDBOX_ENABLED', true),
    ],
];
