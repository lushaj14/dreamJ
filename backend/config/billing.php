<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Payment Provider
    |--------------------------------------------------------------------------
    |
    | This option controls the default payment provider for subscription
    | management and billing operations.
    |
    */

    'default' => env('BILLING_DEFAULT_PROVIDER', 'stripe'),

    /*
    |--------------------------------------------------------------------------
    | Stripe Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Stripe payment processing.
    |
    */

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook' => [
            'secret' => env('STRIPE_WEBHOOK_SECRET'),
            'tolerance' => env('STRIPE_WEBHOOK_TOLERANCE', 300),
        ],
        'currency' => env('STRIPE_CURRENCY', 'usd'),
        'plans' => [
            'premium_monthly' => [
                'price_id' => env('STRIPE_PREMIUM_MONTHLY_PRICE_ID'),
                'amount' => 999, // $9.99
                'interval' => 'month',
            ],
            'premium_yearly' => [
                'price_id' => env('STRIPE_PREMIUM_YEARLY_PRICE_ID'),
                'amount' => 9999, // $99.99
                'interval' => 'year',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Apple App Store Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Apple App Store in-app purchases.
    |
    */

    'appstore' => [
        'shared_secret' => env('APPSTORE_SHARED_SECRET'),
        'sandbox' => env('APPSTORE_SANDBOX', true),
        'verification_url' => [
            'production' => 'https://buy.itunes.apple.com/verifyReceipt',
            'sandbox' => 'https://sandbox.itunes.apple.com/verifyReceipt',
        ],
        'product_ids' => [
            'premium_monthly' => env('APPSTORE_PREMIUM_MONTHLY_ID', 'com.dreamjournal.premium.monthly'),
            'premium_yearly' => env('APPSTORE_PREMIUM_YEARLY_ID', 'com.dreamjournal.premium.yearly'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Google Play Store Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Google Play Store in-app purchases.
    |
    */

    'googleplay' => [
        'package_name' => env('GOOGLE_PLAY_PACKAGE_NAME', 'com.dreamjournal.app'),
        'service_account_json_path' => env('GOOGLE_PLAY_SERVICE_ACCOUNT_JSON_PATH'),
        'product_ids' => [
            'premium_monthly' => env('GOOGLE_PLAY_PREMIUM_MONTHLY_ID', 'premium_monthly'),
            'premium_yearly' => env('GOOGLE_PLAY_PREMIUM_YEARLY_ID', 'premium_yearly'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Subscription Plans
    |--------------------------------------------------------------------------
    |
    | Available subscription plans and their features.
    |
    */

    'plans' => [
        'free' => [
            'name' => 'Free',
            'price' => 0,
            'features' => [
                'dreams_per_month' => 'unlimited',
                'analyses_per_month' => 3,
                'share_cards' => true,
                'community_access' => true,
                'insights' => 'basic',
                'export_data' => false,
                'priority_support' => false,
            ],
        ],
        'premium_monthly' => [
            'name' => 'Premium Monthly',
            'price' => 999, // cents
            'currency' => 'usd',
            'interval' => 'month',
            'features' => [
                'dreams_per_month' => 'unlimited',
                'analyses_per_month' => 'unlimited',
                'share_cards' => true,
                'community_access' => true,
                'insights' => 'advanced',
                'export_data' => true,
                'priority_support' => true,
                'ad_free' => true,
            ],
        ],
        'premium_yearly' => [
            'name' => 'Premium Yearly',
            'price' => 9999, // cents
            'currency' => 'usd',
            'interval' => 'year',
            'features' => [
                'dreams_per_month' => 'unlimited',
                'analyses_per_month' => 'unlimited',
                'share_cards' => true,
                'community_access' => true,
                'insights' => 'advanced',
                'export_data' => true,
                'priority_support' => true,
                'ad_free' => true,
                'yearly_discount' => true,
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Trial Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for free trial periods.
    |
    */

    'trial' => [
        'enabled' => env('BILLING_TRIAL_ENABLED', true),
        'days' => env('BILLING_TRIAL_DAYS', 7),
        'requires_payment_method' => env('BILLING_TRIAL_REQUIRES_PAYMENT', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Security
    |--------------------------------------------------------------------------
    |
    | Security settings for payment provider webhooks.
    |
    */

    'webhook_security' => [
        'verify_signatures' => env('BILLING_VERIFY_WEBHOOK_SIGNATURES', true),
        'allowed_ips' => [
            // Add webhook IP addresses here for additional security
        ],
        'rate_limit' => env('BILLING_WEBHOOK_RATE_LIMIT', 100), // per minute
    ],
];