<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Ads Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains all of the configuration options for the ads system.
    | You may modify these values according to your application's needs.
    |
    */

    'enabled' => env('ADS_ENABLED', true),
    'test_mode' => env('ADS_TEST_MODE', false),
    'version' => '1.0.0',

    /*
    |--------------------------------------------------------------------------
    | Ad Providers
    |--------------------------------------------------------------------------
    |
    | Configure your ad network providers here. Multiple providers can be
    | enabled with priority-based mediation.
    |
    */

    'providers' => [
        'admob' => [
            'name' => 'admob',
            'enabled' => env('ADMOB_ENABLED', true),
            'priority' => 1,
            'app_id' => env('ADMOB_APP_ID'),
            'unit_ids' => [
                'banner' => env('ADMOB_BANNER_UNIT_ID'),
                'native' => env('ADMOB_NATIVE_UNIT_ID'),
                'interstitial' => env('ADMOB_INTERSTITIAL_UNIT_ID'),
                'rewarded' => env('ADMOB_REWARDED_UNIT_ID'),
            ],
            'test_unit_ids' => [
                'banner' => 'ca-app-pub-3940256099942544/6300978111',
                'native' => 'ca-app-pub-3940256099942544/2247696110',
                'interstitial' => 'ca-app-pub-3940256099942544/1033173712',
                'rewarded' => 'ca-app-pub-3940256099942544/5224354917',
            ],
        ],
        'ironsource' => [
            'name' => 'ironsource',
            'enabled' => env('IRONSOURCE_ENABLED', false),
            'priority' => 2,
            'app_id' => env('IRONSOURCE_APP_KEY'),
            'unit_ids' => [
                'banner' => 'DefaultBanner',
                'native' => 'DefaultNative',
                'interstitial' => 'DefaultInterstitial',
                'rewarded' => 'DefaultRewardedVideo',
            ],
        ],
        'meta' => [
            'name' => 'meta',
            'enabled' => env('META_AUDIENCE_ENABLED', false),
            'priority' => 3,
            'app_id' => env('META_AUDIENCE_APP_ID'),
            'unit_ids' => [
                'banner' => env('META_AUDIENCE_BANNER_PLACEMENT_ID'),
                'native' => env('META_AUDIENCE_NATIVE_PLACEMENT_ID'),
                'interstitial' => env('META_AUDIENCE_INTERSTITIAL_PLACEMENT_ID'),
                'rewarded' => env('META_AUDIENCE_REWARDED_PLACEMENT_ID'),
            ],
        ],
        'applovin' => [
            'name' => 'applovin',
            'enabled' => env('APPLOVIN_ENABLED', false),
            'priority' => 4,
            'app_id' => env('APPLOVIN_SDK_KEY'),
            'unit_ids' => [
                'banner' => env('APPLOVIN_BANNER_AD_UNIT_ID'),
                'native' => env('APPLOVIN_NATIVE_AD_UNIT_ID'),
                'interstitial' => env('APPLOVIN_INTERSTITIAL_AD_UNIT_ID'),
                'rewarded' => env('APPLOVIN_REWARDED_AD_UNIT_ID'),
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Ad Placements
    |--------------------------------------------------------------------------
    |
    | Configure each ad placement type with specific rules and limits.
    |
    */

    'placements' => [
        'banner' => [
            'enabled' => env('ADS_BANNER_ENABLED', true),
            'positions' => ['bottom'], // top, bottom
            'refresh_interval' => 30, // seconds
            'min_ecpm' => 0.01, // minimum eCPM threshold
        ],
        'native' => [
            'enabled' => env('ADS_NATIVE_ENABLED', true),
            'frequency' => 8, // show every N items in lists
            'max_per_session' => 10,
            'min_ecpm' => 0.05,
        ],
        'interstitial' => [
            'enabled' => env('ADS_INTERSTITIAL_ENABLED', true),
            'frequency' => 3, // show every N actions
            'max_per_day' => 5,
            'minimum_interval' => 300, // seconds between shows (5 minutes)
            'min_ecpm' => 0.10,
            'triggers' => [
                'analysis_exit',
                'share_complete',
                'dream_saved',
            ],
        ],
        'rewarded' => [
            'enabled' => env('ADS_REWARDED_ENABLED', true),
            'max_per_day' => 3,
            'min_ecpm' => 0.25,
            'rewards' => [
                [
                    'type' => 'premium_preview',
                    'description' => 'Unlock premium analysis preview',
                    'value' => 1,
                    'duration' => 60, // minutes
                ],
                [
                    'type' => 'watermark_removal',
                    'description' => 'Remove watermark from one share',
                    'value' => 1,
                ],
                [
                    'type' => 'extra_analysis',
                    'description' => 'Get detailed dream analysis',
                    'value' => 1,
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Frequency Capping
    |--------------------------------------------------------------------------
    |
    | Global frequency and burnout prevention settings.
    |
    */

    'frequency' => [
        'session_cap' => 15, // max ads per session
        'daily_cap' => 30, // max ads per day
        'minimum_interval' => 60, // seconds between any ads
        'burnout_prevention_enabled' => true,
        'burnout_threshold' => 5, // consecutive impressions before cooldown
        'burnout_cooldown' => 30, // minutes
    ],

    /*
    |--------------------------------------------------------------------------
    | House Ads
    |--------------------------------------------------------------------------
    |
    | Internal promotional ads configuration.
    |
    */

    'house_ads' => [
        'enabled' => env('HOUSE_ADS_ENABLED', true),
        'frequency' => 20, // percentage chance to show house ad instead
        'campaigns' => [
            [
                'id' => 'premium_upgrade_2024',
                'type' => 'premium_upgrade',
                'title' => 'Upgrade to Premium',
                'description' => 'Unlock unlimited dreams, advanced insights, and ad-free experience',
                'image_url' => null,
                'cta_text' => 'Try Free',
                'target_action' => 'premium_upgrade',
                'enabled' => true,
                'priority' => 1,
            ],
            [
                'id' => 'feature_highlight_ai',
                'type' => 'feature_highlight',
                'title' => 'Discover AI Insights',
                'description' => 'Get personalized dream analysis with our advanced AI',
                'image_url' => null,
                'cta_text' => 'Learn More',
                'target_action' => 'feature_tour',
                'enabled' => true,
                'priority' => 2,
            ],
            [
                'id' => 'retention_weekly',
                'type' => 'retention',
                'title' => 'Keep Tracking Your Dreams',
                'description' => 'Build the habit of daily dream journaling',
                'image_url' => null,
                'cta_text' => 'Set Reminder',
                'target_action' => 'profile_settings',
                'enabled' => true,
                'priority' => 3,
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Consent Management
    |--------------------------------------------------------------------------
    |
    | GDPR/CCPA compliance and privacy settings.
    |
    */

    'consent' => [
        'required' => true,
        'gdpr_required' => env('GDPR_REQUIRED', true),
        'ccpa_required' => env('CCPA_REQUIRED', true),
        'att_required' => true, // iOS App Tracking Transparency
        'cmp_enabled' => true,
        'privacy_policy_url' => env('PRIVACY_POLICY_URL', 'https://dreamjournal.app/privacy'),
        'terms_of_service_url' => env('TERMS_OF_SERVICE_URL', 'https://dreamjournal.app/terms'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Analytics & Telemetry
    |--------------------------------------------------------------------------
    |
    | Event tracking and metrics configuration.
    |
    */

    'analytics' => [
        'events_enabled' => env('ADS_ANALYTICS_ENABLED', true),
        'batch_size' => 50,
        'flush_interval' => 300, // seconds
        'retention_days' => 90,
        'track_revenue' => true,
        'track_user_segments' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | A/B Testing
    |--------------------------------------------------------------------------
    |
    | Feature flags for ads A/B experiments.
    |
    */

    'experiments' => [
        'native_frequency_test' => [
            'enabled' => env('AB_TEST_NATIVE_FREQUENCY', false),
            'variants' => [
                'control' => ['frequency' => 8],
                'variant_a' => ['frequency' => 6],
                'variant_b' => ['frequency' => 10],
            ],
            'traffic_allocation' => [
                'control' => 34,
                'variant_a' => 33,
                'variant_b' => 33,
            ],
        ],
        'interstitial_timing_test' => [
            'enabled' => env('AB_TEST_INTERSTITIAL_TIMING', false),
            'variants' => [
                'control' => ['minimum_interval' => 300],
                'variant_a' => ['minimum_interval' => 180],
                'variant_b' => ['minimum_interval' => 420],
            ],
            'traffic_allocation' => [
                'control' => 50,
                'variant_a' => 25,
                'variant_b' => 25,
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Performance Settings
    |--------------------------------------------------------------------------
    |
    | Optimization and performance tuning options.
    |
    */

    'performance' => [
        'preload_ads' => true,
        'cache_duration' => 300, // seconds to cache config
        'timeout' => 30, // seconds for ad load timeout
        'retry_attempts' => 3,
        'retry_delay' => 5, // seconds
    ],

    /*
    |--------------------------------------------------------------------------
    | Regional Settings
    |--------------------------------------------------------------------------
    |
    | Region-specific ad configurations.
    |
    */

    'regions' => [
        'default' => [
            'enabled' => true,
            'providers' => ['admob'],
        ],
        'EU' => [
            'enabled' => true,
            'providers' => ['admob'],
            'consent_required' => true,
            'reduced_frequency' => true,
        ],
        'US' => [
            'enabled' => true,
            'providers' => ['admob', 'ironsource'],
            'ccpa_required' => true,
        ],
        'restricted' => [
            'enabled' => false,
            'providers' => [],
            'reason' => 'Region not supported for ads',
        ],
    ],
];