import React, { useEffect, useCallback, useState } from 'react';
import { RewardedAd, AdEventType, TestIds } from 'expo-ads-admob';
import { useAdsStore } from '../store/ads.slice';
import { useAdRemoteConfig, useAdsEnabled, useFrequencyCheck } from '../hooks/useAdRemoteConfig';
import { AdPlacement, AdReward } from '../model/types';

interface RewardedGateProps {
  placement: AdPlacement;
  rewardType: AdReward['type'];
  onAdClosed?: () => void;
  onAdFailed?: (error: string) => void;
  onRewardEarned?: (reward: AdReward) => void;
  children?: React.ReactNode;
}

interface RewardResult {
  type: string;
  amount: number;
}

export const RewardedGate: React.FC<RewardedGateProps> = ({
  placement,
  rewardType,
  onAdClosed,
  onAdFailed,
  onRewardEarned,
  children,
}) => {
  const [rewardedAd, setRewardedAd] = useState<RewardedAd | null>(null);
  const [isAdReady, setIsAdReady] = useState(false);
  const [isShowing, setIsShowing] = useState(false);
  const [loadAttempts, setLoadAttempts] = useState(0);
  const [rewardEarned, setRewardEarned] = useState(false);

  const { config, sendAdEvent } = useAdRemoteConfig();
  const adsEnabled = useAdsEnabled();
  const frequencyCheck = useFrequencyCheck();
  const {
    sessionMetrics,
    setAdLoadState,
    updateFrequencyCap,
    incrementSessionMetric,
  } = useAdsStore();

  const rewardedConfig = config?.placements.rewarded;
  
  const adUnitId = config?.testMode 
    ? TestIds.REWARDED 
    : config?.providers.find(p => p.name === 'admob')?.unitIds.rewarded;

  // Get reward configuration for this type
  const rewardConfig = rewardedConfig?.rewards.find(r => r.type === rewardType);

  // Initialize rewarded ad
  useEffect(() => {
    if (!adUnitId || !adsEnabled || !rewardedConfig?.enabled || !rewardConfig) {
      return;
    }

    const ad = new RewardedAd(adUnitId);
    setRewardedAd(ad);

    // Set up event listeners
    ad.addEventListener(AdEventType.DID_LOAD, handleAdLoaded);
    ad.addEventListener(AdEventType.DID_FAIL_TO_LOAD, handleAdFailedToLoad);
    ad.addEventListener(AdEventType.DID_OPEN, handleAdOpened);
    ad.addEventListener(AdEventType.DID_CLOSE, handleAdClosed);
    ad.addEventListener(AdEventType.DID_REWARD, handleRewardEarned);
    ad.addEventListener(AdEventType.WILL_LEAVE_APPLICATION, handleAdClicked);

    return () => {
      ad.removeAllListeners();
      setRewardedAd(null);
    };
  }, [adUnitId, adsEnabled, rewardedConfig?.enabled, rewardConfig]);

  // Preload ad when component mounts
  useEffect(() => {
    if (rewardedAd && !isAdReady && loadAttempts < 3) {
      preloadAd();
    }
  }, [rewardedAd, isAdReady, loadAttempts]);

  const handleAdLoaded = useCallback(() => {
    setIsAdReady(true);
    setLoadAttempts(0);
    
    setAdLoadState(`rewarded_${placement}`, {
      isLoaded: true,
      isLoading: false,
      error: null,
    });

    sendAdEvent({
      type: 'load_success',
      adType: 'rewarded',
      placement,
      provider: 'admob',
      metadata: {
        rewardType,
        loadAttempts,
      },
    });
  }, [placement, rewardType, loadAttempts, setAdLoadState, sendAdEvent]);

  const handleAdFailedToLoad = useCallback((error: string) => {
    setIsAdReady(false);
    setLoadAttempts(prev => prev + 1);
    
    setAdLoadState(`rewarded_${placement}`, {
      isLoaded: false,
      isLoading: false,
      error,
      retryCount: loadAttempts + 1,
    });

    sendAdEvent({
      type: 'load_fail',
      adType: 'rewarded',
      placement,
      provider: 'admob',
      metadata: {
        errorMessage: error,
        rewardType,
        loadAttempts: loadAttempts + 1,
      },
    });

    onAdFailed?.(error);

    // Retry loading after delay
    if (loadAttempts < 2) {
      setTimeout(() => {
        preloadAd();
      }, Math.min(1000 * Math.pow(2, loadAttempts), 10000));
    }
  }, [placement, rewardType, loadAttempts, setAdLoadState, sendAdEvent, onAdFailed]);

  const handleAdOpened = useCallback(() => {
    setIsShowing(true);
    setRewardEarned(false);
    
    sendAdEvent({
      type: 'impression',
      adType: 'rewarded',
      placement,
      provider: 'admob',
      metadata: {
        rewardType,
      },
    });

    incrementSessionMetric('totalImpressions');

    // Update frequency cap
    updateFrequencyCap(placement, {
      sessionCount: 1,
      dailyCount: 1,
      consecutiveCount: 1,
    });
  }, [placement, rewardType, sendAdEvent, incrementSessionMetric, updateFrequencyCap]);

  const handleRewardEarned = useCallback((result: RewardResult) => {
    setRewardEarned(true);
    
    if (rewardConfig) {
      sendAdEvent({
        type: 'reward',
        adType: 'rewarded',
        placement,
        provider: 'admob',
        metadata: {
          rewardType,
          rewardValue: rewardConfig.value,
          rewardDuration: rewardConfig.duration,
          adRewardType: result.type,
          adRewardAmount: result.amount,
        },
      });

      incrementSessionMetric('rewardsEarned');
      onRewardEarned?.(rewardConfig);
    }
  }, [placement, rewardType, rewardConfig, sendAdEvent, incrementSessionMetric, onRewardEarned]);

  const handleAdClosed = useCallback(() => {
    setIsShowing(false);
    setIsAdReady(false);
    
    sendAdEvent({
      type: 'close',
      adType: 'rewarded',
      placement,
      provider: 'admob',
      metadata: {
        rewardType,
        rewardEarned,
      },
    });

    onAdClosed?.();
    
    // Preload next ad after a delay
    setTimeout(() => {
      if (rewardedAd) {
        preloadAd();
      }
    }, 10000); // Longer delay for rewarded ads
  }, [placement, rewardType, rewardEarned, sendAdEvent, onAdClosed, rewardedAd]);

  const handleAdClicked = useCallback(() => {
    sendAdEvent({
      type: 'click',
      adType: 'rewarded',
      placement,
      provider: 'admob',
      metadata: {
        rewardType,
      },
    });
  }, [placement, rewardType, sendAdEvent]);

  const preloadAd = useCallback(async () => {
    if (!rewardedAd || isAdReady) return;

    try {
      setAdLoadState(`rewarded_${placement}`, {
        isLoading: true,
        isLoaded: false,
        error: null,
        lastLoadAttempt: Date.now(),
      });

      await rewardedAd.loadAsync();
    } catch (error) {
      const errorMessage = error instanceof Error ? error.message : 'Failed to load rewarded ad';
      handleAdFailedToLoad(errorMessage);
    }
  }, [rewardedAd, isAdReady, placement, handleAdFailedToLoad, setAdLoadState]);

  const showRewardedAd = useCallback(async () => {
    if (!adsEnabled || !rewardedConfig?.enabled || !rewardedAd || !isAdReady || isShowing || !rewardConfig) {
      return false;
    }

    // Check frequency limits
    if (!frequencyCheck(placement)) {
      return false;
    }

    // Check daily cap
    if (sessionMetrics.rewardsEarned >= rewardedConfig.maxPerDay) {
      return false;
    }

    try {
      await rewardedAd.showAsync();
      return true;
    } catch (error) {
      const errorMessage = error instanceof Error ? error.message : 'Failed to show rewarded ad';
      
      sendAdEvent({
        type: 'error',
        adType: 'rewarded',
        placement,
        provider: 'admob',
        metadata: {
          errorMessage,
          rewardType,
        },
      });

      onAdFailed?.(errorMessage);
      return false;
    }
  }, [
    adsEnabled,
    rewardedConfig,
    rewardedAd,
    isAdReady,
    isShowing,
    rewardConfig,
    frequencyCheck,
    placement,
    sessionMetrics.rewardsEarned,
    rewardType,
    sendAdEvent,
    onAdFailed,
  ]);

  // Expose showRewardedAd method to parent components
  React.useImperativeHandle(children, () => ({
    showAd: showRewardedAd,
    isReady: isAdReady,
    isShowing,
    rewardConfig,
  }));

  return null; // This component doesn't render anything
};

// Hook for using RewardedGate functionality
export const useRewardedAd = (placement: AdPlacement, rewardType: AdReward['type']) => {
  const [gateRef, setGateRef] = useState<{
    showAd: () => Promise<boolean>;
    isReady: boolean;
    isShowing: boolean;
    rewardConfig: AdReward | undefined;
  } | null>(null);

  const showAd = useCallback(async () => {
    if (!gateRef) return false;
    return await gateRef.showAd();
  }, [gateRef]);

  const RewardedGateComponent = useCallback((props: any) => (
    <RewardedGate
      placement={placement}
      rewardType={rewardType}
      {...props}
    >
      {setGateRef}
    </RewardedGate>
  ), [placement, rewardType]);

  return {
    showAd,
    isReady: gateRef?.isReady || false,
    isShowing: gateRef?.isShowing || false,
    rewardConfig: gateRef?.rewardConfig,
    RewardedGateComponent,
  };
};

export default RewardedGate;