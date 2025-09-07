import { apiClient } from '../../../shared/api/client';
import {
  ReferralLink,
  ReferralStats,
  CreateReferralLinkRequest,
  GamificationStatus,
  GamificationEvent,
  ABTestVariant,
  ABTestConversion,
  GrowthConfig,
  GrowthMetrics,
  ReferralLinkSchema,
  ReferralStatsSchema,
  GamificationStatusSchema,
  ABTestVariantSchema,
  GrowthConfigSchema,
  GrowthMetricsSchema,
} from '../types';

/**
 * Growth API client for referrals, gamification, and analytics
 */
export class GrowthApiClient {
  // Referral System APIs
  static async createReferralLink(request: CreateReferralLinkRequest): Promise<ReferralLink> {
    const response = await apiClient.post('/growth/referral-links', request);
    return ReferralLinkSchema.parse(response.data.data);
  }

  static async processReferral(referralCode: string, deviceInfo?: Record<string, unknown>): Promise<void> {
    await apiClient.post('/growth/referrals/process', {
      referral_code: referralCode,
      device_info: deviceInfo,
    });
  }

  static async getReferralStats(): Promise<ReferralStats> {
    const response = await apiClient.get('/growth/referral-stats');
    return ReferralStatsSchema.parse(response.data.data);
  }

  static async getUserReferralLinks(): Promise<ReferralLink[]> {
    const response = await apiClient.get('/growth/referral-links');
    return response.data.data.map((item: unknown) => ReferralLinkSchema.parse(item));
  }

  // Gamification APIs
  static async trackGamificationEvent(event: GamificationEvent): Promise<void> {
    await apiClient.post('/growth/gamification/events', {
      event_type: event.eventType,
      event_data: event.eventData,
      occurred_at: event.occurredAt,
    });
  }

  static async getGamificationStatus(): Promise<GamificationStatus> {
    const response = await apiClient.get('/growth/gamification/status');
    return GamificationStatusSchema.parse(response.data.data);
  }

  static async updateUserStreak(eventType: string, eventData?: Record<string, unknown>): Promise<void> {
    await apiClient.post('/growth/gamification/events', {
      event_type: eventType,
      event_data: eventData,
      occurred_at: new Date().toISOString(),
    });
  }

  // A/B Testing APIs
  static async getABTestVariant(experiment: string): Promise<string> {
    const response = await apiClient.get(`/growth/ab-test/variant?experiment=${experiment}`);
    const parsed = ABTestVariantSchema.parse(response.data);
    return parsed.variant;
  }

  static async trackABTestConversion(conversion: ABTestConversion): Promise<void> {
    await apiClient.post('/growth/ab-test/conversion', {
      experiment: conversion.experiment,
      variant: conversion.variant,
      event_type: conversion.eventType,
      value: conversion.value,
    });
  }

  // Growth Configuration APIs
  static async getGrowthConfig(): Promise<GrowthConfig> {
    const response = await apiClient.get('/growth/config');
    return GrowthConfigSchema.parse(response.data.data);
  }

  // Analytics APIs (Admin/Growth Manager only)
  static async getGrowthMetrics(params: {
    period?: string;
    startDate?: string;
    endDate?: string;
    segment?: string;
  }): Promise<GrowthMetrics> {
    const response = await apiClient.get('/growth/metrics', { params });
    return GrowthMetricsSchema.parse(response.data.data);
  }

  static async getCohortAnalysis(params: {
    period?: string;
    cohortType?: string;
    retentionPeriods?: string[];
  }): Promise<unknown> {
    const response = await apiClient.get('/growth/cohort-analysis', { params });
    return response.data.data;
  }

  // Utility methods for sharing and deep linking
  static generateReferralShareText(referralLink: ReferralLink): string {
    return `DreamJournal uygulamasını keşfet! Rüyalarını kaydet, AI ile analiz et ve bilinçaltını keşfet. Benim davet linkim: ${referralLink.fullUrl}`;
  }

  static generateReferralShareData(referralLink: ReferralLink) {
    return {
      title: 'DreamJournal\'a Katıl',
      text: this.generateReferralShareText(referralLink),
      url: referralLink.fullUrl,
    };
  }

  // Deep link handling
  static parseReferralFromDeepLink(url: string): string | null {
    try {
      const urlObj = new URL(url);
      const pathSegments = urlObj.pathname.split('/');
      const referralIndex = pathSegments.indexOf('referral');
      
      if (referralIndex !== -1 && pathSegments[referralIndex + 1]) {
        return pathSegments[referralIndex + 1];
      }
      
      // Check query params as well
      return urlObj.searchParams.get('ref') || urlObj.searchParams.get('referral');
    } catch {
      return null;
    }
  }

  // Analytics tracking helpers
  static trackGrowthEvent(eventName: string, properties?: Record<string, unknown>): void {
    // This would integrate with your analytics service (Mixpanel, Amplitude, etc.)
    if (__DEV__) {
      console.log('Growth Event:', eventName, properties);
    }
    
    // Example integration with analytics
    // Analytics.track(eventName, {
    //   ...properties,
    //   category: 'growth',
    //   timestamp: new Date().toISOString(),
    // });
  }

  // Rate limiting helpers
  static async checkRateLimit(action: 'referral_creation' | 'notification'): Promise<boolean> {
    try {
      await apiClient.get(`/growth/rate-limit/check?action=${action}`);
      return true;
    } catch (error: any) {
      if (error.response?.status === 429) {
        return false;
      }
      throw error;
    }
  }

  // Feature flag helpers
  static async isFeatureEnabled(feature: string): Promise<boolean> {
    try {
      const config = await this.getGrowthConfig();
      
      switch (feature) {
        case 'referrals':
          return config.referralsEnabled;
        case 'gamification':
          return config.gamificationEnabled;
        case 'ab_testing':
          return config.abTestingEnabled;
        default:
          return false;
      }
    } catch {
      return false;
    }
  }

  // Error handling helpers
  static handleGrowthApiError(error: any): string {
    if (error.response?.data?.message) {
      return error.response.data.message;
    }

    if (error.response?.status === 429) {
      return 'Rate limit exceeded. Please try again later.';
    }

    if (error.response?.status === 403) {
      return 'Insufficient permissions for this action.';
    }

    if (error.response?.status >= 500) {
      return 'Server error. Please try again later.';
    }

    return 'An unexpected error occurred. Please try again.';
  }
}