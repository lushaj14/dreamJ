import React, { useEffect, useState, useCallback } from 'react';
import { View, Text, Image, TouchableOpacity, StyleSheet } from 'react-native';
import { PublisherBanner } from 'expo-ads-admob';
import { useAdsStore } from '../store/ads.slice';
import { useAdRemoteConfig, useAdsEnabled, useFrequencyCheck } from '../hooks/useAdRemoteConfig';
import { AdPlacement } from '../model/types';
import { HouseAdNative } from './HouseAdNative';

interface NativeAdProps {
  placement: AdPlacement;
  index?: number; // Position in list for frequency calculation
  style?: any;
  testID?: string;
}

// Mock native ad data structure (in real implementation, this would come from AdMob SDK)
interface NativeAdData {
  headline: string;
  body: string;
  advertiser: string;
  price: string;
  store: string;
  starRating: number;
  images: Array<{ url: string; width: number; height: number }>;
  icon: { url: string; width: number; height: number };
  callToAction: string;
}

export const NativeAd: React.FC<NativeAdProps> = ({
  placement,
  index = 0,
  style,
  testID,
}) => {
  const [isVisible, setIsVisible] = useState(false);
  const [nativeAdData, setNativeAdData] = useState<NativeAdData | null>(null);
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [shouldShowHouseAd, setShouldShowHouseAd] = useState(false);

  const { config, sendAdEvent } = useAdRemoteConfig();
  const adsEnabled = useAdsEnabled();
  const frequencyCheck = useFrequencyCheck();
  const {
    activeHouseAd,
    sessionMetrics,
    setAdLoadState,
    updateFrequencyCap,
    incrementSessionMetric,
  } = useAdsStore();

  const nativeConfig = config?.placements.native;
  const houseAdConfig = config?.houseAds;
  
  const adUnitId = config?.testMode 
    ? 'test-native-unit' 
    : config?.providers.find(p => p.name === 'admob')?.unitIds.native;

  // Check if we should show this native ad based on position and frequency
  useEffect(() => {
    if (!adsEnabled || !nativeConfig?.enabled || !adUnitId) {
      setIsVisible(false);
      return;
    }

    // Check frequency - show every Nth item
    if (index % nativeConfig.frequency !== 0 || index === 0) {
      setIsVisible(false);
      return;
    }

    // Check session limits
    if (sessionMetrics.nativeImpressions >= nativeConfig.maxPerSession) {
      setIsVisible(false);
      return;
    }

    // Check frequency capping
    if (!frequencyCheck(placement)) {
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
    loadNativeAd();
  }, [
    adsEnabled, 
    nativeConfig, 
    index, 
    sessionMetrics.nativeImpressions, 
    frequencyCheck, 
    placement, 
    adUnitId,
    houseAdConfig,
    activeHouseAd
  ]);

  const loadNativeAd = useCallback(async () => {
    if (isLoading || nativeAdData) return;

    setIsLoading(true);
    setError(null);
    
    setAdLoadState(`native_${placement}`, {
      isLoading: true,
      isLoaded: false,
      error: null,
      lastLoadAttempt: Date.now(),
    });

    try {
      // In a real implementation, this would use the AdMob Native Ads SDK
      // For demo purposes, we'll simulate loading
      await new Promise(resolve => setTimeout(resolve, 1000));
      
      // Mock ad data (replace with real AdMob native ad loading)
      const mockAdData: NativeAdData = {
        headline: 'Discover Amazing Apps',
        body: 'Find the perfect apps for your lifestyle. Download now and explore endless possibilities.',
        advertiser: 'App Store',
        price: 'Free',
        store: 'Google Play',
        starRating: 4.5,
        images: [
          { url: 'https://via.placeholder.com/320x180', width: 320, height: 180 }
        ],
        icon: { url: 'https://via.placeholder.com/80x80', width: 80, height: 80 },
        callToAction: 'Install',
      };

      setNativeAdData(mockAdData);
      setAdLoadState(`native_${placement}`, {
        isLoading: false,
        isLoaded: true,
        error: null,
      });

      // Send impression event
      sendAdEvent({
        type: 'impression',
        adType: 'native',
        placement,
        provider: 'admob',
        metadata: {
          position: index,
        },
      });

      incrementSessionMetric('nativeImpressions');
      incrementSessionMetric('totalImpressions');

      // Update frequency cap
      updateFrequencyCap(placement, {
        sessionCount: sessionMetrics.nativeImpressions + 1,
        dailyCount: 1,
        consecutiveCount: 1,
      });
      
    } catch (loadError) {
      const errorMessage = loadError instanceof Error ? loadError.message : 'Failed to load native ad';
      setError(errorMessage);
      
      setAdLoadState(`native_${placement}`, {
        isLoading: false,
        isLoaded: false,
        error: errorMessage,
        retryCount: 1,
      });

      sendAdEvent({
        type: 'error',
        adType: 'native',
        placement,
        provider: 'admob',
        metadata: {
          errorMessage,
          position: index,
        },
      });

      // Try to show house ad as fallback
      if (houseAdConfig?.enabled && activeHouseAd) {
        setShouldShowHouseAd(true);
      } else {
        setIsVisible(false);
      }
    } finally {
      setIsLoading(false);
    }
  }, [
    isLoading, 
    nativeAdData, 
    placement, 
    index, 
    sendAdEvent, 
    setAdLoadState, 
    incrementSessionMetric, 
    updateFrequencyCap, 
    sessionMetrics.nativeImpressions,
    houseAdConfig,
    activeHouseAd
  ]);

  const handleAdClick = useCallback(() => {
    sendAdEvent({
      type: 'click',
      adType: 'native',
      placement,
      provider: 'admob',
      metadata: {
        position: index,
      },
    });
  }, [placement, index, sendAdEvent]);

  if (!isVisible) {
    return null;
  }

  // Show house ad instead of real ad
  if (shouldShowHouseAd && activeHouseAd) {
    return (
      <HouseAdNative
        campaign={activeHouseAd}
        placement={placement}
        style={[styles.container, style]}
        testID={testID}
      />
    );
  }

  // Show loading state
  if (isLoading) {
    return (
      <View style={[styles.container, styles.loadingContainer, style]} testID={testID}>
        <View style={styles.loadingPlaceholder}>
          <Text style={styles.loadingText}>Sponsored</Text>
        </View>
      </View>
    );
  }

  // Don't render if error and no fallback
  if (error && !shouldShowHouseAd) {
    return null;
  }

  // Render native ad
  if (!nativeAdData) {
    return null;
  }

  return (
    <TouchableOpacity 
      style={[styles.container, style]} 
      onPress={handleAdClick}
      activeOpacity={0.8}
      testID={testID}
    >
      <View style={styles.header}>
        <Text style={styles.sponsoredLabel}>Sponsored</Text>
      </View>
      
      <View style={styles.content}>
        <View style={styles.iconContainer}>
          <Image source={{ uri: nativeAdData.icon.url }} style={styles.icon} />
        </View>
        
        <View style={styles.textContent}>
          <Text style={styles.headline} numberOfLines={2}>
            {nativeAdData.headline}
          </Text>
          <Text style={styles.body} numberOfLines={3}>
            {nativeAdData.body}
          </Text>
          <Text style={styles.advertiser}>{nativeAdData.advertiser}</Text>
        </View>
      </View>
      
      {nativeAdData.images.length > 0 && (
        <Image 
          source={{ uri: nativeAdData.images[0].url }} 
          style={styles.image} 
          resizeMode="cover"
        />
      )}
      
      <View style={styles.footer}>
        <View style={styles.ratingContainer}>
          <Text style={styles.rating}>★ {nativeAdData.starRating}</Text>
          <Text style={styles.price}>{nativeAdData.price}</Text>
        </View>
        <View style={styles.ctaButton}>
          <Text style={styles.ctaText}>{nativeAdData.callToAction}</Text>
        </View>
      </View>
    </TouchableOpacity>
  );
};

const styles = StyleSheet.create({
  container: {
    backgroundColor: '#fff',
    borderRadius: 12,
    padding: 16,
    marginVertical: 8,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.1,
    shadowRadius: 4,
    elevation: 3,
    borderWidth: 1,
    borderColor: '#e5e5e5',
  },
  loadingContainer: {
    alignItems: 'center',
    justifyContent: 'center',
    minHeight: 120,
  },
  loadingPlaceholder: {
    padding: 20,
    backgroundColor: '#f5f5f5',
    borderRadius: 8,
  },
  loadingText: {
    color: '#666',
    fontSize: 14,
  },
  header: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 12,
  },
  sponsoredLabel: {
    fontSize: 12,
    color: '#666',
    fontWeight: '500',
    textTransform: 'uppercase',
  },
  content: {
    flexDirection: 'row',
    marginBottom: 12,
  },
  iconContainer: {
    marginRight: 12,
  },
  icon: {
    width: 48,
    height: 48,
    borderRadius: 8,
  },
  textContent: {
    flex: 1,
  },
  headline: {
    fontSize: 16,
    fontWeight: '600',
    color: '#1a1a1a',
    marginBottom: 4,
    lineHeight: 20,
  },
  body: {
    fontSize: 14,
    color: '#666',
    marginBottom: 4,
    lineHeight: 18,
  },
  advertiser: {
    fontSize: 12,
    color: '#999',
    fontWeight: '500',
  },
  image: {
    width: '100%',
    height: 180,
    borderRadius: 8,
    marginBottom: 12,
  },
  footer: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  ratingContainer: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  rating: {
    fontSize: 14,
    color: '#f59e0b',
    fontWeight: '600',
    marginRight: 12,
  },
  price: {
    fontSize: 14,
    color: '#10b981',
    fontWeight: '600',
  },
  ctaButton: {
    backgroundColor: '#6366f1',
    paddingHorizontal: 16,
    paddingVertical: 8,
    borderRadius: 20,
  },
  ctaText: {
    color: '#fff',
    fontSize: 14,
    fontWeight: '600',
  },
});

export default NativeAd;