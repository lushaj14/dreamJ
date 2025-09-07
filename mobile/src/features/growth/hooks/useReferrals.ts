import { useCallback } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { Alert, Share, Linking } from 'react-native';
import * as Clipboard from 'expo-clipboard';
import { GrowthApiClient } from '../api/growthApi';
import {
  ReferralLink,
  ReferralStats,
  CreateReferralLinkRequest,
  UseReferralsReturn,
} from '../types';
import { useAuth } from '../../../shared/hooks/useAuth';
import { showErrorToast, showSuccessToast } from '../../../shared/utils/toast';

/**
 * Hook for managing referral system
 */
export const useReferrals = (): UseReferralsReturn => {
  const { user } = useAuth();
  const queryClient = useQueryClient();

  // Query for user's referral links
  const {
    data: referralLinks,
    isLoading: linksLoading,
    error: linksError,
    refetch: refetchLinks,
  } = useQuery<ReferralLink[]>({
    queryKey: ['referral-links', user?.id],
    queryFn: GrowthApiClient.getUserReferralLinks,
    enabled: !!user,
    staleTime: 1000 * 60 * 10, // 10 minutes
  });

  // Query for referral stats
  const {
    data: referralStats,
    isLoading: statsLoading,
    error: statsError,
    refetch: refetchStats,
  } = useQuery<ReferralStats>({
    queryKey: ['referral-stats', user?.id],
    queryFn: GrowthApiClient.getReferralStats,
    enabled: !!user,
    staleTime: 1000 * 60 * 5, // 5 minutes
  });

  // Mutation for creating referral links
  const createLinkMutation = useMutation({
    mutationFn: GrowthApiClient.createReferralLink,
    onSuccess: (newLink) => {
      queryClient.invalidateQueries({ queryKey: ['referral-links'] });
      queryClient.invalidateQueries({ queryKey: ['referral-stats'] });
      
      showSuccessToast('Davet linki oluşturuldu!');
      
      // Track analytics
      GrowthApiClient.trackGrowthEvent('referral_link_created', {
        userId: user?.id,
        campaign: newLink.campaign,
        source: newLink.source,
      });
    },
    onError: (error) => {
      const message = GrowthApiClient.handleGrowthApiError(error);
      showErrorToast(message);
    },
  });

  // Mutation for processing referrals (when user signs up with a code)
  const processReferralMutation = useMutation({
    mutationFn: async (referralCode: string) => {
      const deviceInfo = await getDeviceInfo();
      await GrowthApiClient.processReferral(referralCode, deviceInfo);
    },
    onSuccess: () => {
      showSuccessToast('Davet kodu başarıyla uygulandı! Premium günler hesabınıza eklendi.');
      
      // Track analytics
      GrowthApiClient.trackGrowthEvent('referral_processed', {
        userId: user?.id,
      });
    },
    onError: (error) => {
      const message = GrowthApiClient.handleGrowthApiError(error);
      showErrorToast(message);
    },
  });

  // Create a new referral link
  const createReferralLink = useCallback(async (request: CreateReferralLinkRequest) => {
    if (!user) {
      throw new Error('User must be authenticated to create referral links');
    }

    // Check if feature is enabled
    const isEnabled = await GrowthApiClient.isFeatureEnabled('referrals');
    if (!isEnabled) {
      throw new Error('Referral system is currently disabled');
    }

    // Check rate limits
    const canCreate = await GrowthApiClient.checkRateLimit('referral_creation');
    if (!canCreate) {
      throw new Error('Rate limit exceeded. Please try again later.');
    }

    return createLinkMutation.mutateAsync(request);
  }, [user, createLinkMutation]);

  // Process a referral code
  const processReferral = useCallback(async (referralCode: string) => {
    if (!user) {
      throw new Error('User must be authenticated to process referrals');
    }

    return processReferralMutation.mutateAsync(referralCode);
  }, [user, processReferralMutation]);

  // Share referral link
  const shareReferralLink = useCallback(async (referralLink: ReferralLink) => {
    try {
      const shareData = GrowthApiClient.generateReferralShareData(referralLink);
      
      const result = await Share.share({
        message: shareData.text,
        url: shareData.url,
        title: shareData.title,
      });

      if (result.action === Share.sharedAction) {
        // Track analytics
        GrowthApiClient.trackGrowthEvent('referral_shared', {
          userId: user?.id,
          referralCode: referralLink.code,
          shareMethod: result.activityType || 'unknown',
        });

        showSuccessToast('Davet linki paylaşıldı!');
      }
    } catch (error) {
      console.error('Error sharing referral link:', error);
      showErrorToast('Paylaşım sırasında bir hata oluştu');
    }
  }, [user]);

  // Copy referral link to clipboard
  const copyReferralLink = useCallback(async (referralLink: ReferralLink) => {
    try {
      await Clipboard.setStringAsync(referralLink.fullUrl);
      showSuccessToast('Davet linki panoya kopyalandı!');
      
      // Track analytics
      GrowthApiClient.trackGrowthEvent('referral_copied', {
        userId: user?.id,
        referralCode: referralLink.code,
      });
    } catch (error) {
      console.error('Error copying referral link:', error);
      showErrorToast('Link kopyalanırken bir hata oluştu');
    }
  }, [user]);

  // Open referral link in browser (for testing)
  const openReferralLink = useCallback(async (referralLink: ReferralLink) => {
    try {
      const canOpen = await Linking.canOpenURL(referralLink.fullUrl);
      if (canOpen) {
        await Linking.openURL(referralLink.fullUrl);
        
        // Track analytics
        GrowthApiClient.trackGrowthEvent('referral_link_opened', {
          userId: user?.id,
          referralCode: referralLink.code,
        });
      } else {
        showErrorToast('Link açılamadı');
      }
    } catch (error) {
      console.error('Error opening referral link:', error);
      showErrorToast('Link açılırken bir hata oluştu');
    }
  }, [user]);

  // Handle incoming referral deep links
  const handleReferralDeepLink = useCallback(async (url: string) => {
    const referralCode = GrowthApiClient.parseReferralFromDeepLink(url);
    
    if (referralCode && user) {
      Alert.alert(
        'Davet Kodu',
        'Bir davet kodu algılandı. Uygulayarak premium günler kazanmak ister misiniz?',
        [
          { text: 'Hayır', style: 'cancel' },
          {
            text: 'Evet',
            onPress: () => processReferral(referralCode),
          },
        ]
      );
    }
  }, [user, processReferral]);

  // Get device info for referral tracking
  const getDeviceInfo = useCallback(async () => {
    // This would integrate with Expo's device info
    // const deviceInfo = await Device.getDeviceTypeAsync();
    // const osInfo = await Device.osName;
    
    return {
      // platform: Platform.OS,
      // deviceType: deviceInfo,
      // osVersion: osInfo,
      timestamp: new Date().toISOString(),
    };
  }, []);

  // Refresh all referral data
  const refreshReferrals = useCallback(async () => {
    await Promise.all([refetchLinks(), refetchStats()]);
  }, [refetchLinks, refetchStats]);

  // Get the primary/most recent referral link
  const getPrimaryReferralLink = useCallback((): ReferralLink | null => {
    if (!referralLinks || referralLinks.length === 0) return null;
    
    // Return the most recent active link
    const activeLinks = referralLinks.filter(link => link.isActive);
    return activeLinks.length > 0 ? activeLinks[0] : null;
  }, [referralLinks]);

  // Calculate referral performance metrics
  const getReferralPerformance = useCallback(() => {
    if (!referralStats || !referralLinks) return null;
    
    return {
      totalLinks: referralLinks.length,
      activeLinks: referralLinks.filter(link => link.isActive).length,
      averageUsage: referralLinks.length > 0 
        ? referralLinks.reduce((sum, link) => sum + link.usedCount, 0) / referralLinks.length
        : 0,
      conversionRate: referralStats.conversionRate,
      totalRewardDays: referralStats.totalRewardDays,
      efficiency: referralStats.successfulReferrals > 0 
        ? referralStats.totalRewardDays / referralStats.successfulReferrals
        : 0,
    };
  }, [referralStats, referralLinks]);

  return {
    referralLinks: referralLinks || [],
    referralStats,
    isLoading: linksLoading || statsLoading || createLinkMutation.isPending || processReferralMutation.isPending,
    error: (linksError || statsError) as Error | null,
    createReferralLink,
    processReferral,
    refreshReferrals,
    // Additional helper methods
    shareReferralLink,
    copyReferralLink,
    openReferralLink,
    handleReferralDeepLink,
    getPrimaryReferralLink,
    getReferralPerformance,
  };
};