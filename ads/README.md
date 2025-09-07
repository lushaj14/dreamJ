# DreamJournal Ads Integration

Complete in-app advertising system for DreamJournal mobile app with AdMob integration, consent management, frequency capping, and telemetry tracking.

## 🎯 Overview

This ads integration provides:
- **AdMob Integration**: Banner, Native, Interstitial, and Rewarded ads
- **Consent Management**: GDPR/CCPA compliance with iOS ATT support  
- **Frequency Capping**: Session and daily limits with burnout prevention
- **House Ads**: Internal promotional campaigns for premium upsells
- **Remote Configuration**: Backend-controlled ad placement and settings
- **Comprehensive Telemetry**: Event tracking for impressions, clicks, errors, rewards
- **A/B Testing**: Remote-configurable experiments for ad optimization

## 📱 Mobile Components

### Core Ad Components

#### BannerAd
```tsx
import { BannerAd } from '@/features/ads/components';

<BannerAd
  placement="banner_journal_list"
  position="bottom"
  size="banner"
  style={{ marginVertical: 8 }}
/>
```

#### NativeAd  
```tsx
import { NativeAd } from '@/features/ads/components';

<NativeAd
  placement="native_journal_feed"
  index={8} // Show every 8th item
/>
```

#### InterstitialGate
```tsx
import { useInterstitialAd } from '@/features/ads/components';

const { showAd, isReady } = useInterstitialAd(
  'interstitial_analysis_exit',
  'analysis_complete'
);

// Show interstitial when leaving analysis screen
const handleExit = async () => {
  const shown = await showAd();
  if (!shown) {
    // Ad not shown, proceed normally
  }
  navigation.goBack();
};
```

#### RewardedGate
```tsx
import { useRewardedAd } from '@/features/ads/components';

const { showAd, rewardConfig } = useRewardedAd(
  'rewarded_premium_preview',
  'premium_preview'
);

const handleWatchAd = async () => {
  const success = await showAd();
  if (success) {
    // User will receive reward after watching
  }
};
```

### Hooks

#### useAdConsent
Manages GDPR/CCPA consent and iOS ATT permissions.

```tsx
import { useAdConsent } from '@/features/ads/hooks';

const {
  consentStatus,
  showConsentDialog,
  updateGDPRConsent,
  requestATTPermission,
} = useAdConsent();
```

#### useAdRemoteConfig  
Fetches configuration from backend and manages event tracking.

```tsx
import { useAdRemoteConfig } from '@/features/ads/hooks';

const {
  config,
  isLoading,
  sendAdEvent,
  syncPendingEvents,
} = useAdRemoteConfig();
```

### State Management

The ads system uses Zustand for state management with persistence:

```tsx
import { useAdsStore } from '@/features/ads/store/ads.slice';

const {
  config,
  consentStatus,
  sessionMetrics,
  frequencyCapState,
  isPremium,
} = useAdsStore();
```

## 🚀 Backend Integration

### API Endpoints

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/api/ads/config` | GET | Get ads configuration for user/region |
| `/api/ads/event` | POST | Log ad events (impression, click, etc.) |
| `/api/ads/analytics` | GET | Get user ad analytics |
| `/api/ads/consent` | POST | Update user consent preferences |
| `/api/ads/house-ads` | GET | Get active house ad campaigns |

### Configuration

Ads behavior is controlled via `config/ads.php`:

```php
return [
    'enabled' => env('ADS_ENABLED', true),
    'test_mode' => env('ADS_TEST_MODE', false),
    
    'providers' => [
        'admob' => [
            'enabled' => env('ADMOB_ENABLED', true),
            'app_id' => env('ADMOB_APP_ID'),
            'unit_ids' => [
                'banner' => env('ADMOB_BANNER_UNIT_ID'),
                'native' => env('ADMOB_NATIVE_UNIT_ID'),
                // ...
            ],
        ],
    ],
    
    'placements' => [
        'banner' => [
            'enabled' => true,
            'positions' => ['bottom'],
            'refresh_interval' => 30,
        ],
        'native' => [
            'enabled' => true,
            'frequency' => 8, // Every 8th item
            'max_per_session' => 10,
        ],
        'interstitial' => [
            'enabled' => true,
            'max_per_day' => 5,
            'minimum_interval' => 300, // 5 minutes
            'triggers' => ['analysis_exit', 'share_complete'],
        ],
        'rewarded' => [
            'enabled' => true,
            'max_per_day' => 3,
            'rewards' => [
                [
                    'type' => 'premium_preview',
                    'description' => 'Unlock premium analysis preview',
                    'value' => 1,
                    'duration' => 60, // minutes
                ],
            ],
        ],
    ],
    
    'frequency' => [
        'session_cap' => 15,
        'daily_cap' => 30,
        'minimum_interval' => 60,
        'burnout_prevention_enabled' => true,
        'burnout_threshold' => 5,
        'burnout_cooldown' => 30, // minutes
    ],
    
    'house_ads' => [
        'enabled' => true,
        'frequency' => 20, // 20% chance
        'campaigns' => [
            [
                'id' => 'premium_upgrade_2024',
                'type' => 'premium_upgrade',
                'title' => 'Upgrade to Premium',
                'description' => 'Unlock unlimited dreams and ad-free experience',
                'cta_text' => 'Try Free',
                'target_action' => 'premium_upgrade',
                'enabled' => true,
            ],
        ],
    ],
];
```

## ⚙️ Setup Instructions

### 1. Backend Setup

1. **Environment Configuration**
```bash
# Copy ads configuration to .env
cp .env.example .env

# Configure AdMob credentials
ADMOB_ENABLED=true
ADMOB_APP_ID=ca-app-pub-your-app-id
ADMOB_BANNER_UNIT_ID=ca-app-pub-your-banner-unit
ADMOB_NATIVE_UNIT_ID=ca-app-pub-your-native-unit
ADMOB_INTERSTITIAL_UNIT_ID=ca-app-pub-your-interstitial-unit
ADMOB_REWARDED_UNIT_ID=ca-app-pub-your-rewarded-unit
```

2. **Database Migration**
```bash
# Run migrations for ads tables
php artisan migrate

# Seed initial ads configuration (optional)
php artisan db:seed --class=AdsSeeder
```

3. **Queue Configuration**
Ads events are processed asynchronously. Ensure Redis and Horizon are running:

```bash
# Start Redis
redis-server

# Start Laravel Horizon for queue processing
php artisan horizon
```

### 2. Mobile Setup

1. **Install Dependencies**
```bash
cd mobile
npm install expo-ads-admob expo-tracking-transparency
```

2. **Configure AdMob**

Update `app.config.js`:
```javascript
export default {
  expo: {
    plugins: [
      [
        "expo-ads-admob",
        {
          androidAppId: process.env.EXPO_PUBLIC_ADMOB_APP_ID_ANDROID,
          iosAppId: process.env.EXPO_PUBLIC_ADMOB_APP_ID_IOS,
        }
      ],
      [
        "expo-tracking-transparency",
        {
          userTrackingUsageDescription: "This app uses advertising identifiers to provide personalized ads."
        }
      ]
    ]
  }
};
```

3. **Environment Configuration**
```bash
# Copy mobile environment template
cp .env.example .env

# Configure AdMob settings
EXPO_PUBLIC_ADS_ENABLED=true
EXPO_PUBLIC_ADS_TEST_MODE=true
EXPO_PUBLIC_ADMOB_APP_ID_IOS=ca-app-pub-test-app-id
EXPO_PUBLIC_ADMOB_APP_ID_ANDROID=ca-app-pub-test-app-id
```

### 3. Privacy Policy Updates

Ensure your privacy policy covers:
- Ad personalization and tracking
- Third-party ad networks (AdMob, etc.)
- Data collection for advertising purposes
- User consent management
- Regional compliance (GDPR/CCPA)

## 🧪 Testing

### Mobile Tests

Run React Native component tests:
```bash
cd mobile
npm test -- --testPathPattern=ads
```

Test files:
- `src/features/ads/components/__tests__/BannerAd.test.tsx`
- `src/features/ads/components/__tests__/ConsentDialog.test.tsx` 
- `src/features/ads/__tests__/useAdConsent.test.ts`

### Backend Tests

Run Laravel feature tests:
```bash
cd backend
php artisan test --filter=AdsConfig
```

### Manual Testing

Use the ads demo screen for manual testing:
```tsx
import { AdDemoScreen } from '@/features/ads/screens';

// Navigate to demo screen in development
navigation.navigate('AdDemo');
```

## 📊 Analytics & Monitoring

### Key Metrics

The system tracks these essential ad metrics:

- **Fill Rate**: Percentage of ad requests that are filled
- **eCPM**: Effective cost per thousand impressions
- **CTR**: Click-through rate
- **ARPU**: Average revenue per user
- **Session Metrics**: Ads per session, session duration impact
- **Consent Rates**: GDPR/CCPA consent percentages

### Event Types

| Event Type | Description | Metadata |
|------------|-------------|----------|
| `impression` | Ad successfully displayed | `ecpm`, `adSize`, `position` |
| `click` | User clicked on ad | `clickPosition` |
| `close` | Ad dismissed | `displayDuration` |
| `error` | Ad failed to load | `errorCode`, `errorMessage` |
| `reward` | Rewarded ad completed | `rewardType`, `rewardValue` |
| `load_start` | Ad loading initiated | `loadAttempt` |
| `load_success` | Ad loaded successfully | `loadLatency` |
| `load_fail` | Ad failed to load | `failureReason` |

### Dashboard Queries

Example analytics queries:

```php
// Daily revenue by provider
$revenueByProvider = DB::table('ad_events')
    ->where('created_at', '>=', now()->subDays(7))
    ->where('revenue', '>', 0)
    ->groupBy('provider')
    ->selectRaw('provider, SUM(revenue) as total_revenue, COUNT(*) as impressions')
    ->get();

// User engagement with ads
$userMetrics = DB::table('ad_events')
    ->join('users', 'ad_events.user_id', '=', 'users.id')
    ->where('ad_events.created_at', '>=', now()->subDays(30))
    ->groupBy('users.subscription_status')
    ->selectRaw('users.subscription_status, COUNT(DISTINCT ad_events.user_id) as unique_users, COUNT(*) as total_events')
    ->get();
```

## 🔒 Privacy & Compliance

### GDPR Compliance

- **Consent Collection**: CMP dialog on first launch
- **Consent Storage**: Encrypted consent strings with timestamps
- **Data Minimization**: Only collect necessary ad identifiers
- **Right to Withdraw**: Users can revoke consent anytime
- **Data Retention**: Automatic cleanup after retention period

### CCPA Compliance  

- **Opt-Out Rights**: "Do Not Sell" option for California users
- **Transparent Disclosure**: Clear privacy policy language
- **Consumer Requests**: Data deletion and access workflows

### iOS App Tracking Transparency (ATT)

- **Pre-Permission Dialog**: Explains value before system prompt
- **Contextual Timing**: Request permission when relevant
- **Graceful Degradation**: App functions without tracking permission

### Implementation Example

```tsx
const ConsentFlow = () => {
  const { showATTPreScreen, requestATTPermission } = useAdConsent();
  
  const handleRequestTracking = async () => {
    // Show pre-permission dialog explaining benefits
    await showATTPreScreen();
    
    // Request system permission
    const result = await requestATTPermission();
    
    if (result === 'granted') {
      // Enable personalized ads
      enablePersonalizedAds();
    } else {
      // Show contextual ads only
      enableContextualAds();
    }
  };
};
```

## 🚀 Production Deployment

### Pre-Launch Checklist

- [ ] Replace test AdMob unit IDs with production IDs
- [ ] Set `ADS_TEST_MODE=false` in production environment
- [ ] Configure proper ad refresh intervals for production traffic
- [ ] Set up monitoring and alerting for ad revenue drops
- [ ] Test ads on both iOS and Android devices
- [ ] Verify consent flows in different regions
- [ ] Configure house ad campaigns for premium conversion
- [ ] Set up A/B tests for ad frequency optimization

### Monitoring & Alerts

Set up alerts for:
- Ad fill rate drops below 80%
- Revenue drops more than 20% day-over-day
- Error rate exceeds 5%
- Consent collection rate drops below 70%

## 🔧 Troubleshooting

### Common Issues

**Ads not showing:**
1. Check if ads are enabled in config
2. Verify AdMob unit IDs are correct
3. Ensure user has given consent (if required)
4. Check frequency capping limits
5. Verify user is not premium

**Low fill rates:**
1. Check ad unit configuration in AdMob console
2. Verify app is approved in AdMob
3. Check regional availability
4. Review ad inventory and mediation setup

**Consent issues:**
1. Verify consent dialog appears on first launch
2. Check console for ATT permission flow
3. Ensure proper consent storage
4. Test in different regions (EU, CA, etc.)

**Performance issues:**
1. Monitor ad load times
2. Check memory usage during ad display
3. Verify ads don't block UI interactions
4. Review frequency capping settings

## 📈 Optimization Tips

### Revenue Optimization

1. **Ad Placement Testing**: A/B test different native ad frequencies
2. **Rewarded Ad Timing**: Offer rewards at natural break points
3. **House Ad Balance**: Mix promotional content with revenue ads
4. **User Segmentation**: Different ad strategies for engaged vs new users

### User Experience

1. **Loading States**: Show skeleton loaders while ads load
2. **Error Handling**: Graceful fallbacks when ads fail
3. **Frequency Management**: Prevent ad fatigue with smart capping
4. **Premium Conversion**: Use house ads to promote paid features

### Technical Performance

1. **Preloading**: Load interstitial/rewarded ads in advance
2. **Caching**: Cache ad configuration to reduce API calls
3. **Batching**: Group ad events for efficient server communication
4. **Monitoring**: Track load times and error rates

## 🤝 Contributing

When working on ads features:

1. Always test with AdMob test IDs first
2. Verify consent flows work in target regions
3. Test frequency capping edge cases
4. Ensure ads don't break app navigation
5. Add telemetry events for new ad interactions
6. Update analytics dashboards for new metrics

## 📋 Changelog

### v1.0.0 (Current)
- Initial AdMob integration with Banner/Native/Interstitial/Rewarded ads
- GDPR/CCPA consent management with iOS ATT support
- Frequency capping and session management
- House ads for premium upsells
- Remote configuration system
- Comprehensive telemetry and analytics
- A/B testing framework for ad optimization

---

For questions or support, please refer to the main DreamJournal documentation or contact the development team.