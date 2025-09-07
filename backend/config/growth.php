<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Growth Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for growth features like referrals, gamification,
    | lifecycle campaigns, and A/B testing
    |
    */

    'referrals' => [
        'enabled' => env('GROWTH_REFERRALS_ENABLED', true),
        'reward_days' => env('GROWTH_REFERRAL_REWARD_DAYS', 7),
        'max_referrals_per_user' => env('GROWTH_MAX_REFERRALS_PER_USER', 50),
        'referrer_reward_days' => env('GROWTH_REFERRER_REWARD_DAYS', 3),
        'minimum_activity_days' => env('GROWTH_MIN_ACTIVITY_DAYS', 3), // New user must be active for this many days
        'link_expiry_days' => env('GROWTH_LINK_EXPIRY_DAYS', 30),
    ],

    'gamification' => [
        'enabled' => env('GROWTH_GAMIFICATION_ENABLED', true),
        'streaks' => [
            'enabled' => env('GROWTH_STREAKS_ENABLED', true),
            'reminder_hour' => env('GROWTH_STREAK_REMINDER_HOUR', 20), // 8 PM
            'max_streak_reminder_days' => env('GROWTH_MAX_STREAK_REMINDER_DAYS', 7),
        ],
        'badges' => [
            'enabled' => env('GROWTH_BADGES_ENABLED', true),
            'thresholds' => [
                'first_dream' => 1,
                'dream_streak_7' => 7,
                'dream_streak_30' => 30,
                'dream_streak_100' => 100,
                'community_engagement' => 10,
                'ai_analysis_count' => 50,
                'yearly_report_generated' => 1,
                'referral_master' => 5,
                'premium_subscriber' => 1,
            ],
        ],
        'points' => [
            'enabled' => env('GROWTH_POINTS_ENABLED', true),
            'rewards' => [
                'dream_recorded' => 10,
                'dream_analyzed' => 5,
                'community_post' => 15,
                'community_reaction' => 2,
                'referral_success' => 100,
                'streak_milestone' => 50, // 7, 14, 21, 30 days
                'premium_upgrade' => 200,
            ],
        ],
    ],

    'lifecycle_campaigns' => [
        'enabled' => env('GROWTH_LIFECYCLE_ENABLED', true),
        'onboarding' => [
            'welcome_delay_minutes' => 5,
            'first_dream_reminder_hours' => 24,
            'second_dream_reminder_hours' => 72,
            'community_intro_delay_hours' => 168, // 1 week
        ],
        'retention' => [
            'inactive_reminder_days' => [7, 14, 30],
            'streak_break_reminder_hours' => 24,
            'analysis_ready_immediate' => true,
        ],
        'winback' => [
            'churned_user_days' => 14, // Consider churned after 14 days inactive
            'winback_campaign_delays' => [1, 7, 21], // Days after churn detected
        ],
        'milestones' => [
            'dream_count_milestones' => [10, 25, 50, 100, 365],
            'streak_milestones' => [7, 30, 100],
            'analysis_milestones' => [10, 50, 100],
        ],
    ],

    'ab_testing' => [
        'enabled' => env('GROWTH_AB_TESTING_ENABLED', true),
        'experiments' => [
            'onboarding_flow' => [
                'enabled' => env('AB_ONBOARDING_ENABLED', true),
                'variants' => ['control', 'detailed_intro', 'minimal_steps'],
                'traffic_split' => [40, 30, 30], // Percentage for each variant
            ],
            'paywall_placement' => [
                'enabled' => env('AB_PAYWALL_ENABLED', true),
                'variants' => ['after_analysis', 'before_analysis', 'insights_only'],
                'traffic_split' => [50, 25, 25],
            ],
            'notification_timing' => [
                'enabled' => env('AB_NOTIFICATION_TIMING_ENABLED', true),
                'variants' => ['morning', 'evening', 'adaptive'],
                'traffic_split' => [33, 34, 33],
            ],
            'referral_incentive' => [
                'enabled' => env('AB_REFERRAL_INCENTIVE_ENABLED', true),
                'variants' => ['7_days', '14_days', '30_days'],
                'traffic_split' => [40, 30, 30],
            ],
        ],
    ],

    'metrics' => [
        'enabled' => env('GROWTH_METRICS_ENABLED', true),
        'north_star' => 'weekly_active_users', // Main metric to track
        'activation_criteria' => [
            'first_dream_recorded' => true,
            'first_analysis_viewed' => true,
            'within_hours' => 24,
        ],
        'retention_cohorts' => [
            'periods' => ['D1', 'D7', 'D14', 'D30', 'D60', 'D90'],
            'segment_by' => ['acquisition_channel', 'device_type', 'country'],
        ],
        'revenue_tracking' => [
            'premium_conversion_goals' => [
                'trial_to_paid' => 0.25, // 25% trial conversion target
                'freemium_to_paid' => 0.05, // 5% freemium conversion target
            ],
            'ltv_calculation_days' => 365,
        ],
    ],

    'privacy' => [
        'gdpr_compliant' => env('GROWTH_GDPR_COMPLIANT', true),
        'ccpa_compliant' => env('GROWTH_CCPA_COMPLIANT', true),
        'consent_required_for' => [
            'push_notifications',
            'email_campaigns',
            'personalized_recommendations',
            'behavioral_tracking',
        ],
        'data_retention_days' => env('GROWTH_DATA_RETENTION_DAYS', 1095), // 3 years
        'anonymize_after_days' => env('GROWTH_ANONYMIZE_AFTER_DAYS', 30),
    ],

    'feature_flags' => [
        'remote_config_enabled' => env('GROWTH_REMOTE_CONFIG_ENABLED', true),
        'kill_switches' => [
            'referral_system' => env('GROWTH_KILL_REFERRALS', false),
            'push_notifications' => env('GROWTH_KILL_PUSH', false),
            'email_campaigns' => env('GROWTH_KILL_EMAIL', false),
            'gamification' => env('GROWTH_KILL_GAMIFICATION', false),
            'ab_testing' => env('GROWTH_KILL_AB_TESTING', false),
        ],
    ],

    'integrations' => [
        'analytics' => [
            'mixpanel' => [
                'enabled' => env('MIXPANEL_ENABLED', true),
                'token' => env('MIXPANEL_TOKEN'),
            ],
            'amplitude' => [
                'enabled' => env('AMPLITUDE_ENABLED', false),
                'api_key' => env('AMPLITUDE_API_KEY'),
            ],
        ],
        'messaging' => [
            'onesignal' => [
                'enabled' => env('ONESIGNAL_ENABLED', true),
                'app_id' => env('ONESIGNAL_APP_ID'),
                'api_key' => env('ONESIGNAL_API_KEY'),
            ],
            'braze' => [
                'enabled' => env('BRAZE_ENABLED', false),
                'api_key' => env('BRAZE_API_KEY'),
                'endpoint' => env('BRAZE_ENDPOINT'),
            ],
        ],
    ],

    'rate_limits' => [
        'referral_creation' => [
            'per_hour' => 5,
            'per_day' => 10,
        ],
        'notification_sending' => [
            'per_user_per_hour' => 2,
            'per_user_per_day' => 10,
        ],
    ],
];