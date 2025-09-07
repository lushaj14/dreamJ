import { z } from 'zod';

// Referral System Types
export const ReferralLinkSchema = z.object({
  id: z.string(),
  code: z.string(),
  campaign: z.string(),
  source: z.string(),
  fullUrl: z.string(),
  isActive: z.boolean(),
  expiresAt: z.string().nullable(),
  maxUses: z.number().nullable(),
  usedCount: z.number(),
  createdAt: z.string(),
  metadata: z.record(z.unknown()).optional(),
});

export const ReferralStatsSchema = z.object({
  totalReferrals: z.number(),
  successfulReferrals: z.number(),
  pendingReferrals: z.number(),
  totalRewardDays: z.number(),
  conversionRate: z.number(),
  activeLinks: z.number(),
  clickThroughRate: z.number().optional(),
});

export const CreateReferralLinkRequestSchema = z.object({
  campaign: z.string().optional().default('general'),
  source: z.string().optional().default('app'),
  metadata: z.record(z.unknown()).optional(),
});

// Gamification Types
export const UserStreakSchema = z.object({
  id: z.string(),
  streakType: z.enum(['dream_recording', 'ai_analysis', 'community_engagement']),
  currentStreak: z.number(),
  longestStreak: z.number(),
  lastActivityDate: z.string().nullable(),
  isActive: z.boolean(),
  todayStatus: z.object({
    status: z.enum(['completed_today', 'can_extend', 'broken']),
    currentStreak: z.number(),
    canExtend: z.boolean(),
    daysBroken: z.number().optional(),
  }),
});

export const UserBadgeSchema = z.object({
  id: z.string(),
  badgeType: z.string(),
  badgeLevel: z.number(),
  earnedAt: z.string(),
  progress: z.number(),
  displayInfo: z.object({
    name: z.string(),
    description: z.string(),
    icon: z.string(),
    color: z.string(),
    rarity: z.enum(['common', 'uncommon', 'rare', 'legendary']),
  }),
  metadata: z.record(z.unknown()).optional(),
});

export const GamificationStatusSchema = z.object({
  streaks: z.array(UserStreakSchema),
  badges: z.array(UserBadgeSchema),
  points: z.object({
    total: z.number(),
    thisWeek: z.number(),
    thisMonth: z.number(),
    rank: z.number().optional(),
    nextMilestone: z.number().optional(),
  }),
  achievements: z.object({
    recentBadges: z.array(UserBadgeSchema),
    streakMilestones: z.array(z.object({
      streakType: z.string(),
      milestone: z.number(),
      achievedAt: z.string(),
    })),
  }),
});

export const GamificationEventSchema = z.object({
  eventType: z.enum([
    'dream_recorded',
    'dream_analyzed',
    'community_post',
    'community_reaction',
    'referral_success',
    'premium_upgraded',
    'yearly_report_generated'
  ]),
  eventData: z.record(z.unknown()).optional(),
  occurredAt: z.string().optional(),
});

// A/B Testing Types
export const ABTestVariantSchema = z.object({
  experiment: z.string(),
  variant: z.string(),
  timestamp: z.string(),
});

export const ABTestConversionSchema = z.object({
  experiment: z.string(),
  variant: z.string(),
  eventType: z.string(),
  value: z.number().optional(),
});

// Growth Configuration Types
export const GrowthConfigSchema = z.object({
  referralsEnabled: z.boolean(),
  gamificationEnabled: z.boolean(),
  abTestingEnabled: z.boolean(),
  experiments: z.record(z.object({
    variants: z.array(z.string()),
    trafficSplit: z.array(z.number()),
  })),
  timestamp: z.string(),
});

// Analytics Types
export const GrowthMetricsSchema = z.object({
  period: z.string(),
  metrics: z.object({
    dau: z.number(),
    wau: z.number(),
    mau: z.number(),
    activationRate: z.number(),
    retentionRates: z.object({
      d1: z.number(),
      d7: z.number(),
      d30: z.number(),
    }),
    referralKFactor: z.number(),
    premiumConversionRate: z.number(),
    arpu: z.number(),
    arppu: z.number().optional(),
  }),
  trends: z.array(z.object({
    date: z.string(),
    value: z.number(),
    metricType: z.string(),
  })),
});

// Component Props Types
export interface ReferralBannerProps {
  onCreateReferral: () => void;
  onShareReferral: (link: ReferralLink) => void;
  className?: string;
  variant?: 'compact' | 'expanded';
}

export interface BadgeStreakCardProps {
  streaks: UserStreak[];
  badges: UserBadge[];
  onStreakTap?: (streak: UserStreak) => void;
  onBadgeTap?: (badge: UserBadge) => void;
  showProgress?: boolean;
  className?: string;
}

export interface InviteFriendsScreenProps {
  onClose: () => void;
  initialReferralLink?: ReferralLink;
}

export interface GrowthAnalyticsProps {
  metrics: GrowthMetrics;
  period: 'day' | 'week' | 'month' | 'quarter';
  onPeriodChange: (period: string) => void;
}

// Hook Return Types
export interface UseStreaksReturn {
  streaks: UserStreak[];
  isLoading: boolean;
  error: Error | null;
  updateStreak: (eventType: string, eventData?: Record<string, unknown>) => Promise<void>;
  refreshStreaks: () => Promise<void>;
}

export interface UseReferralsReturn {
  referralLinks: ReferralLink[];
  referralStats: ReferralStats | null;
  isLoading: boolean;
  error: Error | null;
  createReferralLink: (request: CreateReferralLinkRequest) => Promise<ReferralLink>;
  processReferral: (referralCode: string) => Promise<void>;
  refreshReferrals: () => Promise<void>;
}

export interface UseGamificationReturn {
  status: GamificationStatus | null;
  isLoading: boolean;
  error: Error | null;
  trackEvent: (event: GamificationEvent) => Promise<void>;
  refreshStatus: () => Promise<void>;
}

export interface UseABTestingReturn {
  getVariant: (experiment: string) => Promise<string>;
  trackConversion: (conversion: ABTestConversion) => Promise<void>;
  isLoading: boolean;
  error: Error | null;
}

// Type exports
export type ReferralLink = z.infer<typeof ReferralLinkSchema>;
export type ReferralStats = z.infer<typeof ReferralStatsSchema>;
export type CreateReferralLinkRequest = z.infer<typeof CreateReferralLinkRequestSchema>;
export type UserStreak = z.infer<typeof UserStreakSchema>;
export type UserBadge = z.infer<typeof UserBadgeSchema>;
export type GamificationStatus = z.infer<typeof GamificationStatusSchema>;
export type GamificationEvent = z.infer<typeof GamificationEventSchema>;
export type ABTestVariant = z.infer<typeof ABTestVariantSchema>;
export type ABTestConversion = z.infer<typeof ABTestConversionSchema>;
export type GrowthConfig = z.infer<typeof GrowthConfigSchema>;
export type GrowthMetrics = z.infer<typeof GrowthMetricsSchema>;

// Constants
export const BADGE_RARITIES = {
  common: { color: '#6B7280', priority: 1 },
  uncommon: { color: '#10B981', priority: 2 },
  rare: { color: '#3B82F6', priority: 3 },
  legendary: { color: '#8B5CF6', priority: 4 },
} as const;

export const STREAK_TYPES = {
  dream_recording: {
    displayName: 'Rüya Kaydetme',
    icon: '🌙',
    color: '#4F46E5',
  },
  ai_analysis: {
    displayName: 'Rüya Analizi',
    icon: '🧠',
    color: '#7C3AED',
  },
  community_engagement: {
    displayName: 'Topluluk',
    icon: '🤝',
    color: '#059669',
  },
} as const;

export const GROWTH_EVENTS = {
  REFERRAL_LINK_CREATED: 'growth.referral_link_created',
  REFERRAL_PROCESSED: 'growth.referral_processed',
  STREAK_UPDATED: 'growth.streak_updated',
  BADGE_EARNED: 'growth.badge_earned',
  AB_TEST_VARIANT_ASSIGNED: 'growth.ab_test_variant_assigned',
  AB_TEST_CONVERSION: 'growth.ab_test_conversion',
} as const;