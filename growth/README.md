# DreamJournal Growth Strategy System

## Overview

The DreamJournal Growth Strategy System is a comprehensive product-led growth implementation designed to drive user acquisition, activation, retention, referral, and revenue (AARRR funnel). The system focuses on sustainable growth through referral mechanics, gamification, lifecycle campaigns, A/B testing, and data-driven optimization.

## Table of Contents

1. [Architecture Overview](#architecture-overview)
2. [Growth Features](#growth-features)
3. [Implementation Guide](#implementation-guide)
4. [Analytics & Metrics](#analytics--metrics)
5. [A/B Testing Framework](#ab-testing-framework)
6. [Privacy & Compliance](#privacy--compliance)
7. [API Documentation](#api-documentation)
8. [Deployment Guide](#deployment-guide)
9. [Troubleshooting](#troubleshooting)

## Architecture Overview

### Components

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Mobile App    │    │   Backend API   │    │   Analytics     │
│                 │    │                 │    │                 │
│ • Growth UI     │◄──►│ • GrowthController │◄──►│ • Cohort Analysis│
│ • Hooks/APIs    │    │ • Services      │    │ • Metrics       │
│ • Components    │    │ • Jobs/Events   │    │ • Dashboards    │
└─────────────────┘    └─────────────────┘    └─────────────────┘
```

### Tech Stack

**Backend (Laravel)**
- Laravel 11 with PHP 8.3
- PostgreSQL 15 (JSONB, pgvector)
- Redis (caching, queues)
- Laravel Horizon (queue management)

**Mobile (React Native)**
- React Native with Expo
- TypeScript (strict mode)
- React Query (server state)
- Zustand (client state)
- Zod (validation)

**Analytics**
- Mixpanel/Amplitude integration
- Custom cohort analysis
- Real-time metrics tracking

## Growth Features

### 1. Referral System

**Purpose**: Drive viral growth through user referrals with reward incentives.

**Key Features**:
- Unique referral link generation
- Reward tracking (premium days)
- Conversion analytics
- Social sharing integration

**User Flow**:
1. User creates referral link
2. Shares with friends via social media/messaging
3. New user signs up using referral code
4. Both users receive premium days reward
5. Analytics track conversion funnel

**Configuration** (`backend/config/growth.php`):
```php
'referrals' => [
    'enabled' => true,
    'reward_days' => 7,
    'referrer_reward_days' => 3,
    'max_referrals_per_user' => 50,
    'minimum_activity_days' => 3,
]
```

### 2. Gamification System

**Purpose**: Increase engagement through badges, streaks, and achievement systems.

**Components**:

**Streaks**:
- Dream recording streaks
- AI analysis streaks
- Community engagement streaks
- Milestone notifications

**Badges**:
- Achievement-based rewards
- Rarity system (common, rare, legendary)
- Progress tracking
- Social sharing

**Points System**:
- Activity-based scoring
- Leaderboards
- Milestone rewards

### 3. Lifecycle Campaigns

**Purpose**: Guide users through onboarding, retention, and re-engagement.

**Campaign Types**:

**Onboarding**:
- Welcome message (5 min delay)
- First dream reminder (24h)
- Community introduction (7 days)

**Retention**:
- Inactive user reminders (7, 14, 30 days)
- Streak break alerts
- Feature discovery

**Win-back**:
- Churned user campaigns
- Special offers
- Feature updates

### 4. A/B Testing Framework

**Purpose**: Optimize conversion rates through systematic experimentation.

**Supported Experiments**:
- Onboarding flow variations
- Paywall placement tests
- Notification timing optimization
- Referral incentive amounts

**Statistical Analysis**:
- Automatic significance testing
- Confidence intervals
- Power analysis
- Conversion tracking

### 5. Privacy & Compliance

**GDPR/CCPA Features**:
- Granular consent management
- Data export functionality
- Right to erasure (anonymization)
- Automatic data cleanup
- Privacy-first analytics

## Implementation Guide

### Backend Setup

1. **Install Dependencies**:
```bash
cd backend
composer install
```

2. **Run Migrations**:
```bash
php artisan migrate
php artisan db:seed --class=GrowthSeeder
```

3. **Configure Environment**:
```bash
# Growth System
GROWTH_REFERRALS_ENABLED=true
GROWTH_GAMIFICATION_ENABLED=true
GROWTH_AB_TESTING_ENABLED=true

# Analytics
MIXPANEL_ENABLED=true
MIXPANEL_TOKEN=your_mixpanel_token

# Notifications
ONESIGNAL_ENABLED=true
ONESIGNAL_APP_ID=your_onesignal_app_id
ONESIGNAL_API_KEY=your_onesignal_api_key
```

4. **Start Queue Workers**:
```bash
php artisan horizon
```

### Mobile Setup

1. **Install Dependencies**:
```bash
cd mobile
npm install
```

2. **Configure Growth Hooks**:
```typescript
// In your main App component
import { useReferrals, useStreaks } from './src/features/growth/hooks';

function App() {
  const { handleReferralDeepLink } = useReferrals();
  const { updateStreak } = useStreaks();

  // Handle deep links for referrals
  useEffect(() => {
    Linking.getInitialURL().then(url => {
      if (url) handleReferralDeepLink(url);
    });
  }, []);

  // Track dream recording events
  const onDreamRecorded = () => {
    updateStreak('dream_recorded');
  };

  return (
    // Your app components
  );
}
```

3. **Add Growth Components**:
```typescript
import { ReferralBanner, BadgeStreakCard } from './src/features/growth/components';

// In Profile/Insights screens
<ReferralBanner
  onCreateReferral={() => navigation.navigate('InviteFriends')}
  onShareReferral={(link) => shareReferralLink(link)}
/>

<BadgeStreakCard
  streaks={userStreaks}
  badges={userBadges}
  onStreakTap={(streak) => showStreakDetail(streak)}
  onBadgeTap={(badge) => showBadgeDetail(badge)}
/>
```

## Analytics & Metrics

### North Star Metric
- **Weekly Active Users (WAU)**: Primary growth indicator

### Key Performance Indicators (KPIs)

**Acquisition**:
- User signups
- Referral conversion rate
- Cost per acquisition (CPA)
- K-factor (viral coefficient)

**Activation**:
- First dream recorded within 24h
- First AI analysis completed
- Profile completion rate

**Retention**:
- D1, D7, D30 retention rates
- Cohort retention curves
- Streak maintenance rates

**Referral**:
- Referral link creation rate
- Referral conversion rate
- Viral coefficient
- Referral loop completion

**Revenue**:
- Premium conversion rate
- Average revenue per user (ARPU)
- Lifetime value (LTV)
- Churn rate

### Cohort Analysis

**Cohort Types**:
- Signup cohorts
- First dream cohorts
- Premium trial cohorts

**Retention Periods**:
- D1, D7, D14, D30, D60, D90

**Segmentation**:
- Acquisition channel
- Device type
- Geographic location
- Referral vs organic users

### Dashboards

Access growth dashboards at `/admin/growth/analytics`:

1. **Overview Dashboard**
   - Key metrics summary
   - Growth trends
   - Conversion funnels

2. **Cohort Analysis**
   - Retention heat maps
   - Cohort comparison
   - Trend analysis

3. **A/B Testing**
   - Experiment results
   - Statistical significance
   - Conversion tracking

4. **Referral Analytics**
   - K-factor trends
   - Top referrers
   - Conversion funnel

## A/B Testing Framework

### Creating Experiments

1. **Define Experiment** in `config/growth.php`:
```php
'experiments' => [
    'onboarding_flow' => [
        'enabled' => true,
        'variants' => ['control', 'detailed_intro', 'minimal_steps'],
        'traffic_split' => [40, 30, 30],
    ],
]
```

2. **Implement Variants** in mobile app:
```typescript
const { getVariant } = useABTesting();
const [variant, setVariant] = useState<string>('control');

useEffect(() => {
  getVariant('onboarding_flow').then(setVariant);
}, []);

// Render different flows based on variant
switch (variant) {
  case 'detailed_intro':
    return <DetailedOnboardingFlow />;
  case 'minimal_steps':
    return <MinimalOnboardingFlow />;
  default:
    return <StandardOnboardingFlow />;
}
```

3. **Track Conversions**:
```typescript
const { trackConversion } = useABTesting();

const onConversion = () => {
  trackConversion({
    experiment: 'onboarding_flow',
    variant,
    eventType: 'onboarding_completed',
  });
};
```

### Statistical Analysis

The system automatically calculates:
- **Statistical significance** (p-value < 0.05)
- **Confidence intervals** (95%)
- **Effect size** (lift percentage)
- **Sample size recommendations**

### Experiment Guidelines

1. **Hypothesis-Driven**: Always start with a clear hypothesis
2. **Single Variable**: Test one change at a time
3. **Sufficient Sample Size**: Ensure statistical power
4. **Duration**: Run for full business cycles
5. **Segmentation**: Consider different user segments

## Privacy & Compliance

### GDPR Compliance

**Data Processing Lawful Basis**:
- **Legitimate Interest**: Core app functionality
- **Consent**: Marketing communications
- **Contract**: Premium services

**User Rights Implementation**:
- **Access**: Data export via API
- **Rectification**: Profile editing
- **Erasure**: Account deletion with anonymization
- **Portability**: JSON export format
- **Objection**: Granular consent management

### Consent Management

```typescript
// Consent collection
const consentData = {
  push_notifications: true,
  email_campaigns: false,
  personalized_recommendations: true,
  behavioral_tracking: true,
  analytics_tracking: false,
};

await GrowthApiClient.processConsent(consentData);
```

### Data Retention

- **Active Users**: No automatic deletion
- **Inactive Users**: Anonymization after 30 days of deletion request
- **Analytics Data**: 3-year retention
- **Marketing Data**: Based on consent duration

## API Documentation

### Authentication
All growth endpoints require authentication via Laravel Sanctum:
```
Authorization: Bearer {token}
```

### Core Endpoints

#### Referral System
```
POST /api/growth/referral-links
GET  /api/growth/referral-stats
POST /api/growth/referrals/process
```

#### Gamification
```
POST /api/growth/gamification/events
GET  /api/growth/gamification/status
```

#### A/B Testing
```
GET  /api/growth/ab-test/variant?experiment={name}
POST /api/growth/ab-test/conversion
```

#### Analytics (Admin Only)
```
GET /api/growth/metrics
GET /api/growth/cohort-analysis
```

### Response Formats

All responses follow consistent JSON structure:
```json
{
  "data": { /* Response payload */ },
  "message": "Success message",
  "timestamp": "2024-01-01T00:00:00Z"
}
```

Error responses:
```json
{
  "message": "Error description",
  "errors": { /* Validation errors */ },
  "code": "ERROR_CODE"
}
```

## Deployment Guide

### Production Checklist

**Backend**:
- [ ] Environment variables configured
- [ ] Database migrations run
- [ ] Queue workers started (Horizon)
- [ ] Redis configured
- [ ] Rate limiting configured
- [ ] Analytics integration tested

**Mobile**:
- [ ] API endpoints updated
- [ ] Deep linking configured
- [ ] Push notifications setup
- [ ] Analytics tracking enabled
- [ ] A/B testing integrated

**Analytics**:
- [ ] Mixpanel/Amplitude connected
- [ ] Event tracking verified
- [ ] Dashboards accessible
- [ ] Alert thresholds set

### Monitoring

**Key Metrics to Monitor**:
- API response times
- Queue job processing
- Error rates
- Conversion rates
- User engagement

**Alerting**:
- Failed job notifications
- API downtime alerts
- Conversion rate drops
- High error rates

### Scaling Considerations

**Database**:
- Index optimization for growth queries
- Read replicas for analytics
- Partitioning for large datasets

**Queue Processing**:
- Multiple queue workers
- Job batching for bulk operations
- Dead letter queue monitoring

**Caching**:
- Redis cache optimization
- CDN for static assets
- Database query caching

## Troubleshooting

### Common Issues

**Referral Links Not Working**:
1. Check if referrals are enabled in config
2. Verify deep linking setup
3. Check rate limiting
4. Validate referral code format

**Streaks Not Updating**:
1. Verify event tracking calls
2. Check queue processing
3. Validate timezone settings
4. Confirm database updates

**Notifications Not Sending**:
1. Check OneSignal/Braze configuration
2. Verify user consent settings
3. Confirm quiet hours configuration
4. Check notification preferences

**A/B Tests Not Assigning**:
1. Verify experiment is enabled
2. Check traffic split configuration
3. Confirm user assignment logic
4. Validate variant implementation

### Debug Commands

```bash
# Check queue status
php artisan horizon:status

# View failed jobs
php artisan queue:failed

# Clear growth caches
php artisan cache:clear --tags=growth

# Run growth health check
php artisan growth:health-check
```

### Performance Optimization

**Database Queries**:
- Use eager loading for relationships
- Add indexes for frequently queried columns
- Consider query optimization for large datasets

**API Responses**:
- Implement response caching
- Use pagination for large datasets
- Optimize JSON serialization

**Mobile Performance**:
- Cache user preferences locally
- Implement offline-first approach
- Optimize image loading for badges

## Best Practices

### Development
1. **Test-Driven Development**: Write tests for all growth features
2. **Feature Flags**: Use feature flags for gradual rollouts
3. **Monitoring**: Implement comprehensive logging and monitoring
4. **Documentation**: Keep API documentation up-to-date

### Analytics
1. **Event Naming**: Use consistent event naming conventions
2. **Data Quality**: Validate data before sending to analytics
3. **Privacy**: Respect user privacy preferences
4. **Retention**: Design queries for long-term data retention

### User Experience
1. **Progressive Disclosure**: Don't overwhelm users with all features
2. **Clear Value Proposition**: Explain benefits of each feature
3. **Personalization**: Tailor experience based on user behavior
4. **Performance**: Ensure growth features don't impact core app performance

## Contributing

1. Follow Laravel and React Native best practices
2. Write comprehensive tests for new features
3. Update documentation for API changes
4. Follow privacy-first development principles
5. Consider accessibility in all UI components

## Support

For technical support or questions:
- Review this documentation
- Check the troubleshooting section
- Examine the codebase tests for examples
- Refer to the API documentation

---

**Last Updated**: January 2025  
**Version**: 1.0.0  
**License**: Proprietary