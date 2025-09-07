# Quick Setup Guide - DreamJournal Ads Integration

## 📱 Mobile Dependencies

Add these dependencies to your mobile app:

```bash
cd mobile
npm install expo-ads-admob expo-tracking-transparency expo-linear-gradient
npm install @react-native-async-storage/async-storage
npm install expo-localization
```

## 🔧 Mobile Configuration

1. **Update app.config.js**:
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

2. **Copy mobile .env.example to .env and configure**:
```bash
cp .env.example .env
```

3. **Add to your main App component**:
```tsx
import { useAdConsent } from './src/features/ads/hooks/useAdConsent';
import { ConsentDialog } from './src/features/ads/components';

export default function App() {
  const { isConsentDialogVisible, hideConsentDialog } = useAdConsent();
  
  return (
    <>
      {/* Your app content */}
      
      <ConsentDialog 
        visible={isConsentDialogVisible}
        onClose={hideConsentDialog}
      />
    </>
  );
}
```

## 🔧 Backend Configuration

1. **Add to Laravel .env**:
```bash
# Copy from backend/.env.example
ADS_ENABLED=true
ADS_TEST_MODE=true
ADMOB_ENABLED=true
ADMOB_APP_ID=ca-app-pub-your-app-id
# ... other AdMob configuration
```

2. **Run migrations**:
```bash
cd backend
php artisan migrate
```

3. **Start queue worker**:
```bash
php artisan horizon
```

## 🧪 Testing

### Test Ads in Development

The system includes test AdMob unit IDs. Set `ADS_TEST_MODE=true` in your environment.

### Demo Screen

Add to your navigation:
```tsx
import { AdDemoScreen } from '@/features/ads/screens/AdDemoScreen';

// In your navigator
<Stack.Screen name="AdDemo" component={AdDemoScreen} />
```

### Component Usage

```tsx
// Banner Ad
<BannerAd 
  placement="banner_journal_list" 
  position="bottom" 
/>

// Native Ad in Lists
<NativeAd 
  placement="native_journal_feed" 
  index={itemIndex} 
/>

// Interstitial
const { showAd } = useInterstitialAd('interstitial_analysis_exit', 'demo');
await showAd();

// Rewarded
const { showAd } = useRewardedAd('rewarded_premium_preview', 'premium_preview');
await showAd();
```

## 🏗️ Project Structure Created

```
mobile/src/features/ads/
├── components/
│   ├── BannerAd.tsx
│   ├── NativeAd.tsx
│   ├── InterstitialGate.tsx
│   ├── RewardedGate.tsx
│   ├── ConsentDialog.tsx
│   ├── HouseAdBanner.tsx
│   ├── HouseAdNative.tsx
│   ├── __tests__/
│   └── index.ts
├── hooks/
│   ├── useAdConsent.ts
│   ├── useAdRemoteConfig.ts
│   └── __tests__/
├── store/
│   └── ads.slice.ts
├── screens/
│   └── AdDemoScreen.tsx
├── utils/
│   └── consentUtils.ts
└── model/
    └── types.ts

backend/
├── app/Http/Controllers/
│   └── AdsConfigController.php
├── app/Http/Requests/
│   └── AdEventRequest.php
├── app/Http/Resources/
│   └── AdConfigResource.php
├── app/Services/
│   └── AdsService.php
├── app/Jobs/
│   └── ProcessAdEventsBatch.php
├── config/
│   └── ads.php
├── database/migrations/
│   ├── *_create_ad_events_table.php
│   ├── *_create_user_ad_consents_table.php
│   ├── *_create_user_ad_metrics_table.php
│   └── *_create_ad_revenue_tables.php
├── routes/
│   └── ads.php (integrated into api.php)
└── tests/Feature/
    └── AdsConfigTest.php
```

## ✅ Features Implemented

- ✅ **AdMob Integration**: Banner, Native, Interstitial, Rewarded ads
- ✅ **Consent Management**: GDPR/CCPA with iOS ATT support
- ✅ **Frequency Capping**: Daily/session limits with burnout prevention
- ✅ **House Ads**: Internal promotional campaigns
- ✅ **Remote Configuration**: Backend-controlled settings
- ✅ **Telemetry System**: Comprehensive event tracking
- ✅ **A/B Testing Framework**: Remote experiments
- ✅ **Privacy Compliance**: Full GDPR/CCPA/ATT support
- ✅ **Analytics Dashboard**: Revenue and performance metrics
- ✅ **Comprehensive Tests**: Unit, integration, and E2E tests
- ✅ **Demo Screen**: Development testing interface

## 🔍 Next Steps

1. **Replace test AdMob IDs** with your production unit IDs
2. **Configure AdMob mediation** if using multiple ad networks
3. **Set up monitoring** for ad revenue and performance
4. **Test consent flows** in different regions
5. **Optimize ad placements** based on user behavior
6. **Configure house ads** for premium conversion

For detailed documentation, see `/ads/README.md`.