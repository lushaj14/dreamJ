export interface AdConfig {
  enabled: boolean;
  placements: AdPlacements;
  frequency: AdFrequency;
  providers: AdProvider[];
  houseAds: HouseAdConfig;
  consent: ConsentConfig;
  testMode: boolean;
  version: string;
}

export interface AdPlacements {
  banner: BannerAdConfig;
  native: NativeAdConfig;
  interstitial: InterstitialAdConfig;
  rewarded: RewardedAdConfig;
}

export interface BannerAdConfig {
  enabled: boolean;
  positions: ('top' | 'bottom')[];
  refreshInterval: number; // seconds
  minECPM: number;
  testUnitId?: string;
}

export interface NativeAdConfig {
  enabled: boolean;
  frequency: number; // every N items in lists
  maxPerSession: number;
  minECPM: number;
  testUnitId?: string;
}

export interface InterstitialAdConfig {
  enabled: boolean;
  frequency: number; // every N actions
  maxPerDay: number;
  minimumInterval: number; // seconds between shows
  minECPM: number;
  testUnitId?: string;
  triggers: string[]; // specific trigger points
}

export interface RewardedAdConfig {
  enabled: boolean;
  maxPerDay: number;
  rewards: AdReward[];
  minECPM: number;
  testUnitId?: string;
}

export interface AdFrequency {
  sessionCap: number;
  dailyCap: number;
  minimumInterval: number; // seconds
  burnoutPreventionEnabled: boolean;
  burnoutThreshold: number; // consecutive impressions before cooldown
  burnoutCooldown: number; // minutes
}

export interface AdProvider {
  name: 'admob' | 'ironsource' | 'meta' | 'applovin';
  enabled: boolean;
  priority: number;
  appId: string;
  unitIds: {
    banner: string;
    native: string;
    interstitial: string;
    rewarded: string;
  };
  config: Record<string, any>;
}

export interface HouseAdConfig {
  enabled: boolean;
  frequency: number; // mix ratio with real ads
  campaigns: HouseAdCampaign[];
}

export interface HouseAdCampaign {
  id: string;
  type: 'premium_upgrade' | 'feature_highlight' | 'retention';
  title: string;
  description: string;
  imageUrl?: string;
  ctaText: string;
  targetAction: string;
  enabled: boolean;
  priority: number;
}

export interface ConsentConfig {
  required: boolean;
  gdprRequired: boolean;
  ccpaRequired: boolean;
  attRequired: boolean; // iOS App Tracking Transparency
  cmpEnabled: boolean;
  privacyPolicyUrl: string;
  termsOfServiceUrl: string;
}

export interface AdReward {
  type: 'premium_preview' | 'watermark_removal' | 'extra_analysis' | 'unlock_feature';
  description: string;
  value: number;
  duration?: number; // minutes for temporary unlocks
}

export interface AdEvent {
  type: 'impression' | 'click' | 'close' | 'reward' | 'error' | 'load_start' | 'load_success' | 'load_fail';
  adType: 'banner' | 'native' | 'interstitial' | 'rewarded' | 'house';
  placement: string;
  provider?: string;
  timestamp: number;
  sessionId: string;
  userId?: string;
  metadata?: {
    loadLatency?: number;
    errorCode?: string;
    errorMessage?: string;
    revenue?: number;
    ecpm?: number;
    networkName?: string;
    adSize?: string;
    creativeId?: string;
  };
}

export interface AdMetrics {
  impressions: number;
  clicks: number;
  ctr: number; // click-through rate
  revenue: number;
  fillRate: number;
  eCPM: number; // effective cost per mille
  arpu: number; // average revenue per user
  loadTime: number; // average load time
  errorRate: number;
  sessionMetrics: SessionAdMetrics;
}

export interface SessionAdMetrics {
  totalImpressions: number;
  interstitialShown: number;
  bannerImpressions: number;
  nativeImpressions: number;
  rewardsEarned: number;
  startTime: number;
  lastAdShown: number;
}

export interface ConsentStatus {
  hasConsent: boolean;
  gdprConsent: boolean | null;
  ccpaConsent: boolean | null;
  attStatus: 'not_determined' | 'restricted' | 'denied' | 'authorized' | null;
  consentString?: string;
  lastUpdated: number;
  version: string;
}

export interface AdLoadState {
  isLoaded: boolean;
  isLoading: boolean;
  error: string | null;
  lastLoadAttempt: number;
  retryCount: number;
}

export interface FrequencyCapState {
  dailyCount: number;
  sessionCount: number;
  lastReset: number;
  consecutiveCount: number;
  inBurnoutCooldown: boolean;
  cooldownUntil: number;
}

export type AdPlacement = 
  | 'banner_journal_list'
  | 'banner_community_feed'
  | 'banner_insights_list'
  | 'native_journal_feed'
  | 'native_community_feed'
  | 'interstitial_analysis_exit'
  | 'interstitial_share_complete'
  | 'rewarded_premium_preview'
  | 'rewarded_watermark_removal'
  | 'house_ad_premium_upsell';

export type AdEventType = 'impression' | 'click' | 'close' | 'reward' | 'error' | 'load_start' | 'load_success' | 'load_fail';

export type AdSize = 'banner' | 'large_banner' | 'medium_rectangle' | 'full_banner' | 'smart_banner';