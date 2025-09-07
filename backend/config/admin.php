<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Admin Panel Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the DreamJournal admin panel including roles,
    | permissions, feature flags, and system settings.
    |
    */

    'default_admin_role' => 'super_admin',
    'session_timeout' => env('ADMIN_SESSION_TIMEOUT', 60), // minutes
    
    /*
    |--------------------------------------------------------------------------
    | Role-Based Access Control
    |--------------------------------------------------------------------------
    */
    'roles' => [
        'super_admin' => [
            'name' => 'Super Administrator',
            'description' => 'Full system access including user management and system configuration',
            'permissions' => ['*'],
        ],
        'admin' => [
            'name' => 'Administrator',
            'description' => 'Standard admin access for daily operations',
            'permissions' => [
                'users.view', 'users.edit', 'users.ban',
                'community.moderate', 'community.view_reports',
                'ads.configure', 'ads.view_analytics',
                'growth.configure', 'analytics.view',
                'audit.view'
            ],
        ],
        'moderator' => [
            'name' => 'Community Moderator',
            'description' => 'Community content moderation only',
            'permissions' => [
                'community.moderate', 'community.view_reports',
                'users.view', 'audit.view'
            ],
        ],
        'analyst' => [
            'name' => 'Data Analyst',
            'description' => 'Analytics and reporting access only',
            'permissions' => [
                'analytics.view', 'ads.view_analytics', 
                'users.view', 'audit.view'
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Feature Flags & System Settings
    |--------------------------------------------------------------------------
    */
    'feature_flags' => [
        'community_enabled' => env('FEATURE_COMMUNITY_ENABLED', true),
        'ads_enabled' => env('FEATURE_ADS_ENABLED', true),
        'ai_analysis_enabled' => env('FEATURE_AI_ANALYSIS_ENABLED', true),
        'premium_features_enabled' => env('FEATURE_PREMIUM_ENABLED', true),
        'referral_system_enabled' => env('FEATURE_REFERRAL_ENABLED', false),
        'push_notifications_enabled' => env('FEATURE_PUSH_NOTIFICATIONS_ENABLED', true),
        'data_export_enabled' => env('FEATURE_DATA_EXPORT_ENABLED', true),
        'maintenance_mode' => env('ADMIN_MAINTENANCE_MODE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Growth & Gamification Settings
    |--------------------------------------------------------------------------
    */
    'growth' => [
        'referral_reward_days' => env('REFERRAL_REWARD_DAYS', 7),
        'streak_thresholds' => [7, 30, 90, 365], // days
        'gamification_enabled' => env('GAMIFICATION_ENABLED', true),
        'badge_system_enabled' => env('BADGE_SYSTEM_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Analytics & Reporting
    |--------------------------------------------------------------------------
    */
    'analytics' => [
        'retention_periods' => [1, 7, 30, 90], // days
        'cohort_analysis_enabled' => true,
        'revenue_tracking_enabled' => true,
        'export_formats' => ['csv', 'pdf', 'xlsx'],
        'data_retention_days' => env('ANALYTICS_RETENTION_DAYS', 730),
    ],

    /*
    |--------------------------------------------------------------------------
    | Moderation Settings
    |--------------------------------------------------------------------------
    */
    'moderation' => [
        'auto_flag_threshold' => env('AUTO_FLAG_THRESHOLD', 3),
        'ban_escalation_days' => [1, 7, 30, 0], // 0 = permanent
        'toxicity_threshold' => env('TOXICITY_THRESHOLD', 0.8),
        'require_approval' => env('REQUIRE_POST_APPROVAL', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Ads Configuration
    |--------------------------------------------------------------------------
    */
    'ads' => [
        'placements' => [
            'banner_journal' => [
                'name' => 'Journal List Banner',
                'type' => 'banner',
                'frequency' => 'always',
                'enabled' => true,
            ],
            'banner_community' => [
                'name' => 'Community Feed Banner',
                'type' => 'banner',
                'frequency' => 'always',
                'enabled' => true,
            ],
            'native_community' => [
                'name' => 'Community Native Ads',
                'type' => 'native',
                'frequency' => 'every_8_posts',
                'enabled' => true,
            ],
            'interstitial_analysis' => [
                'name' => 'Post-Analysis Interstitial',
                'type' => 'interstitial',
                'frequency' => 'daily_limit_2',
                'enabled' => true,
            ],
            'rewarded_premium' => [
                'name' => 'Premium Feature Unlock',
                'type' => 'rewarded',
                'frequency' => 'on_demand',
                'enabled' => true,
            ],
        ],
        'frequency_caps' => [
            'interstitial_daily' => env('AD_INTERSTITIAL_DAILY_CAP', 2),
            'rewarded_daily' => env('AD_REWARDED_DAILY_CAP', 3),
        ],
        'minimum_ecpm' => env('AD_MINIMUM_ECPM', 0.5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Security Settings
    |--------------------------------------------------------------------------
    */
    'security' => [
        'max_failed_logins' => env('ADMIN_MAX_FAILED_LOGINS', 5),
        'lockout_duration' => env('ADMIN_LOCKOUT_DURATION', 900), // seconds
        'require_2fa' => env('ADMIN_REQUIRE_2FA', false),
        'ip_whitelist' => env('ADMIN_IP_WHITELIST', ''),
        'audit_log_retention_days' => env('AUDIT_LOG_RETENTION_DAYS', 365),
    ],

    /*
    |--------------------------------------------------------------------------
    | GDPR/KVKV Compliance
    |--------------------------------------------------------------------------
    */
    'compliance' => [
        'data_retention_days' => env('DATA_RETENTION_DAYS', 2555), // 7 years
        'anonymization_delay_days' => env('ANONYMIZATION_DELAY_DAYS', 30),
        'export_formats' => ['json', 'csv'],
        'auto_delete_enabled' => env('AUTO_DELETE_ENABLED', false),
    ],
];