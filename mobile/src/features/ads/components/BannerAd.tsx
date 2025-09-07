import React, { useEffect, useState, useCallback } from 'react';
import { View, StyleSheet, Dimensions } from 'react-native';
import { BannerAd as ExpoAdBanner, BannerAdSize, TestIds } from 'expo-ads-admob';
import { useAdsStore } from '../store/ads.slice';
import { useAdRemoteConfig, useAdsEnabled } from '../hooks/useAdRemoteConfig';
import { AdPlacement, AdSize } from '../model/types';
import { HouseAdBanner } from './HouseAdBanner';

const { width: screenWidth } = Dimensions.get('window');

interface BannerAdProps {
  placement: AdPlacement;
  position?: 'top' | 'bottom';
  size?: AdSize;
  style?: any;
  testID?: string;
}

const getAdMobBannerSize = (size: AdSize): BannerAdSize => {
  switch (size) {
    case 'banner':
      return BannerAdSize.Banner;
    case 'large_banner':
      return BannerAdSize.LargeBanner;
    case 'medium_rectangle':
      return BannerAdSize.MediumRectangle;
    case 'full_banner':
      return BannerAdSize.FullBanner;
    case 'smart_banner':
      return BannerAdSize.SmartBannerPortrait;
    default:
      return BannerAdSize.Banner;
  }
};

const getBannerHeight = (size: AdSize): number => {
  switch (size) {
    case 'banner':
      return 50;
    case 'large_banner':
      return 100;
    case 'medium_rectangle':
      return 250;
    case 'full_banner':
      return 60;
    case 'smart_banner':
      return screenWidth > 728 ? 90 : 50;
    default:
      return 50;
  }
};

export const BannerAd: React.FC<BannerAdProps> = ({
  placement,
  position = 'bottom',
  size = 'banner',
  style,
  testID,
}) => {
  const [isVisible, setIsVisible] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [shouldShowHouseAd, setShouldShowHouseAd] = useState(false);
  
  const { config, sendAdEvent } = useAdRemoteConfig();
  const adsEnabled = useAdsEnabled();
  const {
    activeHouseAd,
    setActiveHouseAd,
    setAdLoadState,
    updateFrequencyCap,
    incrementSessionMetric,
  } = useAdsStore();

  const bannerConfig = config?.placements.banner;
  const houseAdConfig = config?.houseAds;
  
  const adUnitId = config?.testMode 
    ? TestIds.BANNER 
    : config?.providers.find(p => p.name === 'admob')?.unitIds.banner;

  // Check if we should show ad
  useEffect(() => {
    if (!adsEnabled || !bannerConfig?.enabled || !adUnitId) {
      setIsVisible(false);
      return;
    }

    if (!bannerConfig.positions.includes(position)) {
      setIsVisible(false);
      return;
    }

    // Check house ad frequency
    if (houseAdConfig?.enabled && activeHouseAd) {
      const random = Math.random() * 100;
      if (random < houseAdConfig.frequency) {
        setShouldShowHouseAd(true);
        setIsVisible(true);
        return;
      }
    }

    setShouldShowHouseAd(false);
    setIsVisible(true);
  }, [adsEnabled, bannerConfig, position, adUnitId, houseAdConfig, activeHouseAd]);

  const handleAdLoaded = useCallback(() => {
    setError(null);
    setAdLoadState(`banner_${placement}`, {
      isLoaded: true,
      isLoading: false,
      error: null,
    });

    sendAdEvent({
      type: 'impression',
      adType: 'banner',
      placement,
      provider: 'admob',
      metadata: {
        adSize: size,
        position,
      },
    });

    incrementSessionMetric('bannerImpressions');
    incrementSessionMetric('totalImpressions');

    // Update frequency cap
    updateFrequencyCap(placement, {
      sessionCount: 1,
      dailyCount: 1,
      consecutiveCount: 1,
    });
  }, [placement, size, position, sendAdEvent, setAdLoadState, incrementSessionMetric, updateFrequencyCap]);

  const handleAdFailedToLoad = useCallback((error: string) => {
    setError(error);
    setAdLoadState(`banner_${placement}`, {
      isLoaded: false,
      isLoading: false,
      error,
      retryCount: 1,
    });

    sendAdEvent({
      type: 'error',
      adType: 'banner',
      placement,
      provider: 'admob',
      metadata: {
        errorMessage: error,
        adSize: size,
        position,
      },
    });

    // Try to show house ad as fallback
    if (houseAdConfig?.enabled && activeHouseAd) {
      setShouldShowHouseAd(true);
    } else {
      setIsVisible(false);
    }
  }, [placement, size, position, sendAdEvent, setAdLoadState, houseAdConfig, activeHouseAd]);

  const handleAdClicked = useCallback(() => {
    sendAdEvent({
      type: 'click',
      adType: 'banner',
      placement,
      provider: 'admob',
      metadata: {
        adSize: size,
        position,
      },
    });
  }, [placement, size, position, sendAdEvent]);

  if (!isVisible) {
    return null;
  }

  // Show house ad instead of real ad
  if (shouldShowHouseAd && activeHouseAd) {
    return (
      <HouseAdBanner
        campaign={activeHouseAd}
        placement={placement}
        style={[styles.container, { height: getBannerHeight(size) }, style]}
        testID={testID}
      />
    );
  }

  // Don't render if no ad unit ID
  if (!adUnitId) {
    return null;
  }

  const bannerHeight = getBannerHeight(size);

  return (
    <View style={[styles.container, { height: bannerHeight }, style]} testID={testID}>
      <ExpoAdBanner
        bannerSize={getAdMobBannerSize(size)}
        adUnitID={adUnitId}
        onDidReceiveAd={handleAdLoaded}
        onDidFailToReceiveAdWithError={handleAdFailedToLoad}
        onWillPresentScreen={handleAdClicked}
        style={[styles.banner, { height: bannerHeight }]}
      />
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: '#f5f5f5',
    borderRadius: 8,
    overflow: 'hidden',
  },
  banner: {
    width: '100%',
  },
});

export default BannerAd;