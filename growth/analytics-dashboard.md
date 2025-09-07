# DreamJournal Analytics Dashboard Specifications

## Overview

This document outlines the analytics dashboards and metrics tracking system for the DreamJournal growth strategy. The dashboards provide comprehensive insights into user behavior, growth performance, and business metrics.

## Dashboard Architecture

```
┌─────────────────────────────────────────────────────────┐
│                    Analytics Platform                    │
├─────────────────────────────────────────────────────────┤
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐    │
│  │  Overview   │  │   Cohort    │  │  A/B Test   │    │
│  │ Dashboard   │  │  Analysis   │  │ Analytics   │    │
│  └─────────────┘  └─────────────┘  └─────────────┘    │
├─────────────────────────────────────────────────────────┤
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐    │
│  │  Referral   │  │    User     │  │   Growth    │    │
│  │ Analytics   │  │ Lifecycle   │  │   Metrics   │    │
│  └─────────────┘  └─────────────┘  └─────────────┘    │
└─────────────────────────────────────────────────────────┘
```

## 1. Overview Dashboard

### Purpose
High-level view of key growth metrics and business health indicators.

### Key Metrics

#### Growth Metrics Card
```
┌─────────────────────────────────────────┐
│              Growth Metrics             │
├─────────────────────────────────────────┤
│  DAU: 2,543 (↑ 12%)    WAU: 12,876     │
│  MAU: 45,231 (↑ 8%)    Retention D7: 35%│
│  New Users: 234 (today)  Churn: 2.1%   │
└─────────────────────────────────────────┘
```

#### Revenue Metrics Card
```
┌─────────────────────────────────────────┐
│             Revenue Metrics             │
├─────────────────────────────────────────┤
│  MRR: $12,450 (↑ 15%)   ARPU: $2.78    │
│  Premium Conv: 4.2%     LTV: $34.50    │
│  Trial-to-Paid: 22%     Churn: 4.1%    │
└─────────────────────────────────────────┘
```

#### Engagement Metrics Card
```
┌─────────────────────────────────────────┐
│           Engagement Metrics            │
├─────────────────────────────────────────┤
│  Dreams/User/Day: 1.2   Active Streaks: 67%│
│  AI Analyses: 1,876     Badges Earned: 234 │
│  Community Posts: 89    Shares: 156        │
└─────────────────────────────────────────┘
```

### Time Series Charts

#### User Acquisition Trend (30 days)
```
New Users per Day
   500 ┤
   400 ┤     ╭─╮
   300 ┤   ╭─╯ ╰─╮     ╭─╮
   200 ┤ ╭─╯     ╰─╮ ╭─╯ ╰─╮
   100 ┤╭╯         ╰─╯     ╰─
     0 └─────────────────────────
       1    7    14    21    30 days
```

#### Retention Curve
```
Retention Rate by Days
  100% ┤╮
   80% ┤╰╮
   60% ┤ ╰╮
   40% ┤  ╰─╮
   20% ┤    ╰─╮
    0% └──────╰────────────────
       D1 D3 D7 D14 D30 D60 D90
```

### Conversion Funnel
```
┌─────────────────────────────────────────┐
│            Activation Funnel            │
├─────────────────────────────────────────┤
│  Sign Up        │ 100% │ █████████████  │
│  Profile Setup  │  78% │ ██████████     │
│  First Dream    │  65% │ ████████       │
│  AI Analysis    │  54% │ ███████        │
│  Premium Trial  │  12% │ █              │
│  Premium Sub    │   4% │ ▌              │
└─────────────────────────────────────────┘
```

## 2. Cohort Analysis Dashboard

### Purpose
Track user retention and behavior patterns across different user cohorts.

### Cohort Retention Heatmap

```
         │ D1  │ D7  │D14 │D30 │D60 │D90 │
─────────┼─────┼─────┼────┼────┼────┼────┤
2024-01  │ 78% │ 45% │38% │25% │18% │12% │
2024-02  │ 82% │ 48% │41% │28% │21% │15% │
2024-03  │ 85% │ 52% │44% │31% │24% │18% │
2024-04  │ 88% │ 55% │47% │34% │27% │21% │
```

Color coding:
- 🟩 Green: >40% retention
- 🟨 Yellow: 20-40% retention  
- 🟥 Red: <20% retention

### Cohort Size Comparison

```
Cohort Size by Month
  2000 ┤
  1500 ┤     ██
  1000 ┤ ██  ██  ██
   500 ┤ ██  ██  ██  ██
     0 └──────────────────
       Jan Feb Mar Apr May
```

### Cohort Performance Insights

```
┌─────────────────────────────────────────┐
│            Cohort Insights              │
├─────────────────────────────────────────┤
│ • Apr cohort shows 15% better D30       │
│   retention vs baseline                 │
│ • Referral users have 23% higher        │
│   retention than organic users          │
│ • Weekend signups show higher           │
│   engagement in first week              │
│ • Premium trial users 3x more likely    │
│   to be retained at D90                 │
└─────────────────────────────────────────┘
```

## 3. A/B Testing Analytics

### Purpose
Monitor and analyze ongoing experiments and their statistical significance.

### Active Experiments

```
┌─────────────────────────────────────────┐
│           Active Experiments            │
├─────────────────────────────────────────┤
│ Onboarding Flow                         │
│ • Control: 40% (n=1,200) Conv: 12%     │
│ • Detailed: 30% (n=900) Conv: 15% ↑    │
│ • Minimal: 30% (n=900) Conv: 14% ↑     │
│ Status: 95% Confident Winner: Detailed │
├─────────────────────────────────────────┤
│ Paywall Timing                          │
│ • After Analysis: 50% (n=800) Conv: 8% │
│ • Before Analysis: 50% (n=800) Conv: 6%│
│ Status: 78% Confident Need More Data    │
└─────────────────────────────────────────┘
```

### Statistical Analysis

```
┌─────────────────────────────────────────┐
│        Experiment: Onboarding Flow      │
├─────────────────────────────────────────┤
│ Metric: Trial Conversion Rate           │
│ Control: 12.3% (±1.2%)                  │
│ Detailed: 15.1% (±1.4%)                 │
│ Lift: +22.8% (p=0.023) ✅               │
│ Confidence: 95.7%                       │
│ Sample Size: Sufficient                 │
│ Recommendation: Ship "Detailed"         │
└─────────────────────────────────────────┘
```

### Conversion Timeline

```
Cumulative Conversion Rate
   20% ┤
   15% ┤     ┌─Detailed
   10% ┤   ┌─┤
    5% ┤ ┌─┘ │─Control
    0% └─────────────────
       1  3  7  14  21 days
```

## 4. Referral Analytics Dashboard

### Purpose
Track viral growth performance and referral program effectiveness.

### Referral Funnel

```
┌─────────────────────────────────────────┐
│             Referral Funnel             │
├─────────────────────────────────────────┤
│  Links Created     │ 2,345 │ ████████   │
│  Links Shared      │ 1,876 │ ██████     │
│  Clicks            │ 4,234 │ █████████  │
│  Signups           │   987 │ ███        │
│  Activated Users   │   654 │ ██         │
└─────────────────────────────────────────┘
```

### K-Factor Analysis

```
┌─────────────────────────────────────────┐
│              K-Factor Trends            │
├─────────────────────────────────────────┤
│ Current K-Factor: 0.28                  │
│ Target K-Factor: 0.40 (for growth)     │
│                                         │
│ K-Factor = Invites × Conv Rate          │
│ 0.28 = 2.3 invites × 12% conversion    │
│                                         │
│ To reach target:                        │
│ • Increase invites to 3.3 OR           │
│ • Increase conversion to 17%            │
└─────────────────────────────────────────┘
```

### Top Referrers

```
┌─────────────────────────────────────────┐
│              Top Referrers              │
├─────────────────────────────────────────┤
│ 1. User#1234    47 referrals  141 days │
│ 2. User#5678    32 referrals   89 days │
│ 3. User#9012    28 referrals   67 days │
│ 4. User#3456    24 referrals   45 days │
│ 5. User#7890    21 referrals   34 days │
└─────────────────────────────────────────┘
```

### Referral Channel Performance

```
Channel Conversion Rates
WhatsApp  ████████████ 23%
Instagram █████████    18%
Twitter   ██████       12%
Email     ████         8%
Other     ███          6%
```

## 5. User Lifecycle Dashboard

### Purpose
Track user progression through lifecycle stages and identify improvement opportunities.

### Lifecycle Stage Distribution

```
┌─────────────────────────────────────────┐
│           User Lifecycle Stages         │
├─────────────────────────────────────────┤
│ New (0-7 days)      │ 2,345 │ 18%      │
│ Activated (8-30)    │ 3,456 │ 26%      │  
│ Engaged (31-90)     │ 4,567 │ 35%      │
│ Power (>90 days)    │ 2,789 │ 21%      │
└─────────────────────────────────────────┘
```

### Lifecycle Transitions

```
Stage Progression Flow (30 days)
New Users    │ 1,000 │ ████████████████
  ↓ 65%      │  650  │ ██████████
Activated    │  650  │ ██████████
  ↓ 45%      │  293  │ ████
Engaged      │  293  │ ████
  ↓ 78%      │  228  │ ███
Power Users  │  228  │ ███
```

### Lifecycle Metrics by Cohort

```
┌─────────────────────────────────────────┐
│      Lifecycle Performance (D30)        │
├─────────────────────────────────────────┤
│ Organic Users:                          │
│ • Activation: 52%  • Engagement: 28%    │
│                                         │
│ Referral Users:                         │
│ • Activation: 68%  • Engagement: 41%    │
│                                         │
│ Premium Trial Users:                    │
│ • Activation: 89%  • Engagement: 76%    │
└─────────────────────────────────────────┘
```

## 6. Growth Metrics Dashboard

### Purpose
Comprehensive view of all growth-related metrics and KPIs.

### Growth Scorecard

```
┌─────────────────────────────────────────┐
│             Growth Scorecard            │
├─────────────────────────────────────────┤
│ Acquisition    │ B+ │ ████████          │
│ Activation     │ A- │ █████████████     │
│ Retention      │ B  │ ████████████      │
│ Referral       │ C+ │ ██████            │
│ Revenue        │ B+ │ ████████████      │
│                │    │                   │
│ Overall Growth │ B+ │ ████████████      │
└─────────────────────────────────────────┘
```

### Growth Goals vs Actuals

```
┌─────────────────────────────────────────┐
│            Monthly Goals (April)        │
├─────────────────────────────────────────┤
│ New Users     │ Goal: 3,000 │ Act: 3,245│ ✅
│ D7 Retention  │ Goal: 45%   │ Act: 42%  │ ⚠️
│ Premium Conv  │ Goal: 5%    │ Act: 4.2% │ ❌
│ K-Factor      │ Goal: 0.35  │ Act: 0.28 │ ❌
│ MRR Growth    │ Goal: $2K   │ Act: $2.3K│ ✅
└─────────────────────────────────────────┘
```

### Predictive Analytics

```
┌─────────────────────────────────────────┐
│           Growth Predictions            │
├─────────────────────────────────────────┤
│ Next Month Forecast:                    │
│ • New Users: 3,400 (±200)              │
│ • MRR: $14,800 (±$800)                 │
│ • DAU: 2,800 (±150)                    │
│                                         │
│ Based on current trends:                │
│ • 78% confidence in user growth         │
│ • 82% confidence in revenue growth      │
└─────────────────────────────────────────┘
```

## 7. Real-Time Monitoring

### Live Metrics

```
┌─────────────────────────────────────────┐
│              Live Dashboard             │
├─────────────────────────────────────────┤
│ Active Users (now)     │ 1,234          │
│ Dreams Created (today) │ 2,876          │
│ Sign-ups (today)       │ 234            │
│ Referrals (today)      │ 45             │
│ Premium Trials (today) │ 23             │
│ API Response Time      │ 234ms          │
│ Queue Jobs Pending     │ 12             │
└─────────────────────────────────────────┘
```

### Alerts & Notifications

```
┌─────────────────────────────────────────┐
│           Active Alerts (2)             │
├─────────────────────────────────────────┤
│ 🔴 Premium conversion down 15% vs       │
│    yesterday. Check paywall flow.       │
│                                         │
│ 🟡 Queue processing delay >5 min.       │
│    Check Horizon dashboard.             │
└─────────────────────────────────────────┘
```

## 8. Custom Reports

### Export Options

```
┌─────────────────────────────────────────┐
│              Export Options             │
├─────────────────────────────────────────┤
│ 📊 Cohort Analysis     │ CSV │ Excel    │
│ 📈 Growth Metrics      │ PDF │ JSON     │
│ 🔬 A/B Test Results   │ CSV │ PDF      │
│ 👥 User Segments      │ CSV │ Excel    │
│ 💰 Revenue Analytics  │ PDF │ JSON     │
└─────────────────────────────────────────┘
```

### Scheduled Reports

```
┌─────────────────────────────────────────┐
│           Scheduled Reports             │
├─────────────────────────────────────────┤
│ Weekly Growth Summary   │ Every Monday  │
│ Monthly Cohort Analysis │ 1st of month  │
│ A/B Test Status        │ Bi-weekly     │
│ Executive Dashboard    │ Monthly       │
└─────────────────────────────────────────┘
```

## 9. Implementation Details

### Data Pipeline

```
User Actions → Event Tracking → Data Warehouse → Analytics Dashboard
     ↓              ↓               ↓                    ↓
Mobile App    Mixpanel/         PostgreSQL         React Dashboard
Backend API   Amplitude         Analytics DB        + Chart.js
```

### Refresh Intervals

- **Real-time metrics**: Every 30 seconds
- **Daily metrics**: Every 15 minutes  
- **Cohort analysis**: Every 4 hours
- **A/B test results**: Every hour
- **Predictive models**: Daily

### Performance Optimization

```sql
-- Example optimized query for cohort analysis
SELECT 
  date_trunc('week', created_at) as cohort_week,
  COUNT(*) as cohort_size,
  COUNT(CASE WHEN last_login_at > created_at + INTERVAL '7 days' 
        THEN 1 END) as retained_d7
FROM users 
WHERE created_at >= NOW() - INTERVAL '3 months'
GROUP BY cohort_week
ORDER BY cohort_week;
```

### Caching Strategy

- **Dashboard queries**: Redis cache (15 min TTL)
- **Real-time metrics**: In-memory cache (30 sec TTL)
- **Historical data**: Database materialized views
- **User sessions**: Session storage

## 10. Access Control

### Role-Based Access

```
┌─────────────────────────────────────────┐
│             Access Matrix               │
├─────────────────────────────────────────┤
│ Role          │ Overview │ A/B │ Cohort │
├───────────────┼──────────┼─────┼────────┤
│ Admin         │    ✅    │ ✅  │   ✅   │
│ Growth PM     │    ✅    │ ✅  │   ✅   │
│ Data Analyst  │    ✅    │ ✅  │   ✅   │
│ Developer     │    ✅    │ ❌  │   ❌   │
│ Support       │    ✅    │ ❌  │   ❌   │
└─────────────────────────────────────────┘
```

### Data Security

- **PII Protection**: All user data anonymized in analytics
- **Data Encryption**: In-transit and at-rest encryption
- **Audit Logging**: All dashboard access logged
- **GDPR Compliance**: Data retention and deletion policies

---

This analytics dashboard system provides comprehensive insights into DreamJournal's growth performance while maintaining user privacy and data security standards.