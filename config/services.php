<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'payments' => [
        // The demo gateway signs the raw webhook body with this shared secret.
        'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET', 'demo-webhook-secret'),
    ],

    // Paymob (Egypt). Everything stays empty by default: with no keys the app
    // runs exactly as before, with bookings that expire after the hold window.
    'paymob' => [
        'secret_key' => env('PAYMOB_SECRET_KEY'),
        'public_key' => env('PAYMOB_PUBLIC_KEY'),
        'hmac_secret' => env('PAYMOB_HMAC_SECRET'),
        // Integration IDs from the Paymob dashboard: one for cards, one for
        // wallets. Leave an entry empty to hide that method.
        'integration_ids' => [
            'card' => env('PAYMOB_CARD_INTEGRATION_ID'),
            'wallet' => env('PAYMOB_WALLET_INTEGRATION_ID'),
        ],
        // 'unified' redirects to the hosted Unified Checkout page.
        'checkout_mode' => env('PAYMOB_CHECKOUT_MODE', 'unified'),
        'base_url' => env('PAYMOB_BASE_URL', 'https://accept.paymob.com'),
        'checkout_url' => env('PAYMOB_CHECKOUT_URL', 'https://eg.checkout.paymob.com'),
    ],
];
