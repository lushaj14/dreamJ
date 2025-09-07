import React, { useEffect, useCallback, useState } from 'react';
import { InterstitialAd, AdEventType, TestIds } from 'expo-ads-admob';
import { useAdsStore } from '../store/ads.slice';
import { useAdRemoteConfig, useAdsEnabled, useFrequencyCheck } from '../hooks/useAdRemoteConfig';
import { AdPlacement } from '../model/types';

interface InterstitialGateProps {
  placement: AdPlacement;
  trigger: string;
  onAdClosed?: () => void;
  onAdFailed?: (error: string) => void;
  children?: React.ReactNode;
}

export const InterstitialGate: React.FC<InterstitialGateProps> = ({
  placement,
  trigger,
  onAdClosed,
  onAdFailed,
  children,
}) => {
  const [interstitialAd, setInterstitialAd] = useState<InterstitialAd | null>(null);
  const [isAdReady, setIsAdReady] = useState(false);
  const [isShowing, setIsShowing] = useState(false);
  const [loadAttempts, setLoadAttempts] = useState(0);

  const { config, sendAdEvent } = useAdRemoteConfig();
  const adsEnabled = useAdsEnabled();
  const frequencyCheck = useFrequencyCheck();
  const {
    sessionMetrics,
    setAdLoadState,
    updateFrequencyCap,
    incrementSessionMetric,
  } = useAdsStore();

  const interstitialConfig = config?.placements.interstitial;
  
  const adUnitId = config?.testMode 
    ? TestIds.INTERSTITIAL 
    : config?.providers.find(p => p.name === 'admob')?.unitIds.interstitial;

  // Initialize interstitial ad
  useEffect(() => {
    if (!adUnitId || !adsEnabled || !interstitialConfig?.enabled) {
      return;
    }

    const ad = new InterstitialAd(adUnitId);
    setInterstitialAd(ad);

    // Set up event listeners
    ad.addEventListener(AdEventType.DID_LOAD, handleAdLoaded);
    ad.addEventListener(AdEventType.DID_FAIL_TO_LOAD, handleAdFailedToLoad);
    ad.addEventListener(AdEventType.DID_OPEN, handleAdOpened);
    ad.addEventListener(AdEventType.DID_CLOSE, handleAdClosed);
    ad.addEventListener(AdEventType.WILL_LEAVE_APPLICATION, handleAdClicked);

    return () => {
      ad.removeAllListeners();
      setInterstitialAd(null);
    };
  }, [adUnitId, adsEnabled, interstitialConfig?.enabled]);

  // Preload ad when component mounts
  useEffect(() => {
    if (interstitialAd && !isAdReady && loadAttempts < 3) {
      preloadAd();
    }
  }, [interstitialAd, isAdReady, loadAttempts]);

  const handleAdLoaded = useCallback(() => {
    setIsAdReady(true);
    setLoadAttempts(0);
    
    setAdLoadState(`interstitial_${placement}`, {
      isLoaded: true,
      isLoading: false,
      error: null,
    });

    sendAdEvent({
      type: 'load_success',
      adType: 'interstitial',
      placement,
      provider: 'admob',
      metadata: {
        trigger,
        loadAttempts,
      },
    });
  }, [placement, trigger, loadAttempts, setAdLoadState, sendAdEvent]);

  const handleAdFailedToLoad = useCallback((error: string) => {
    setIsAdReady(false);
    setLoadAttempts(prev => prev + 1);
    
    setAdLoadState(`interstitial_${placement}`, {
      isLoaded: false,
      isLoading: false,
      error,
      retryCount: loadAttempts + 1,
    });

    sendAdEvent({
      type: 'load_fail',
      adType: 'interstitial',
      placement,
      provider: 'admob',
      metadata: {
        errorMessage: error,
        trigger,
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
  }, [placement, trigger, loadAttempts, setAdLoadState, sendAdEvent, onAdFailed]);

  const handleAdOpened = useCallback(() => {
    setIsShowing(true);
    
    sendAdEvent({
      type: 'impression',
      adType: 'interstitial',
      placement,
      provider: 'admob',
      metadata: {
        trigger,
      },
    });

    incrementSessionMetric('interstitialShown');
    incrementSessionMetric('totalImpressions');

    // Update frequency cap
    updateFrequencyCap(placement, {
      sessionCount: sessionMetrics.interstitialShown + 1,
      dailyCount: 1,
      consecutiveCount: 1,
    });
  }, [placement, trigger, sendAdEvent, incrementSessionMetric, updateFrequencyCap, sessionMetrics.interstitialShown]);

  const handleAdClosed = useCallback(() => {
    setIsShowing(false);
    setIsAdReady(false);
    
    sendAdEvent({
      type: 'close',
      adType: 'interstitial',
      placement,
      provider: 'admob',
      metadata: {
        trigger,
      },
    });

    onAdClosed?.();
    
    // Preload next ad after a delay
    setTimeout(() => {
      if (interstitialAd) {
        preloadAd();
      }
    }, 5000);
  }, [placement, trigger, sendAdEvent, onAdClosed, interstitialAd]);

  const handleAdClicked = useCallback(() => {
    sendAdEvent({
      type: 'click',
      adType: 'interstitial',
      placement,
      provider: 'admob',
      metadata: {
        trigger,
      },
    });
  }, [placement, trigger, sendAdEvent]);

  const preloadAd = useCallback(async () => {
    if (!interstitialAd || isAdReady) return;

    try {
      setAdLoadState(`interstitial_${placement}`, {
        isLoading: true,
        isLoaded: false,
        error: null,
        lastLoadAttempt: Date.now(),
      });

      await interstitialAd.loadAsync();
    } catch (error) {
      const errorMessage = error instanceof Error ? error.message : 'Failed to load interstitial';
      handleAdFailedToLoad(errorMessage);
    }
  }, [interstitialAd, isAdReady, placement, handleAdFailedToLoad, setAdLoadState]);

  const showInterstitial = useCallback(async () => {
    if (!adsEnabled || !interstitialConfig?.enabled || !interstitialAd || !isAdReady || isShowing) {
      return false;
    }

    // Check if trigger is allowed
    if (!interstitialConfig.triggers.includes(trigger)) {
      return false;
    }

    // Check frequency limits
    if (!frequencyCheck(placement)) {
      return false;
    }

    // Check daily cap
    if (sessionMetrics.interstitialShown >= interstitialConfig.maxPerDay) {
      return false;
    }

    // Check minimum interval
    const now = Date.now();
    const timeSinceLastAd = now - sessionMetrics.lastAdShown;
    if (timeSinceLastAd < interstitialConfig.minimumInterval * 1000) {
      return false;
    }

    try {
      await interstitialAd.showAsync();
      return true;
    } catch (error) {
      const errorMessage = error instanceof Error ? error.message : 'Failed to show interstitial';
      
      sendAdEvent({
        type: 'error',
        adType: 'interstitial',
        placement,
        provider: 'admob',
        metadata: {
          errorMessage,
          trigger,
        },
      });

      onAdFailed?.(errorMessage);
      return false;
    }
  }, [
    adsEnabled,
    interstitialConfig,
    interstitialAd,
    isAdReady,
    isShowing,
    trigger,
    frequencyCheck,
    placement,
    sessionMetrics,
    sendAdEvent,
    onAdFailed,
  ]);

  // Expose showInterstitial method to parent components
  React.useImperativeHandle(children, () => ({
    showAd: showInterstitial,
    isReady: isAdReady,
    isShowing,
  }));

  return null; // This component doesn't render anything
};

// Hook for using InterstitialGate functionality
export const useInterstitialAd = (placement: AdPlacement, trigger: string) => {
  const [gateRef, setGateRef] = useState<{
    showAd: () => Promise<boolean>;
    isReady: boolean;
    isShowing: boolean;
  } | null>(null);

  const showAd = useCallback(async () => {
    if (!gateRef) return false;
    return await gateRef.showAd();
  }, [gateRef]);

  const InterstitialGateComponent = useCallback((props: any) => (
    <InterstitialGate
      placement={placement}
      trigger={trigger}
      {...props}
    >
      {setGateRef}
    </InterstitialGate>
  ), [placement, trigger]);

  return {
    showAd,
    isReady: gateRef?.isReady || false,
    isShowing: gateRef?.isShowing || false,
    InterstitialGateComponent,
  };
};

export default InterstitialGate;