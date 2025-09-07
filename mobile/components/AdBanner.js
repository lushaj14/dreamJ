import React from 'react';
import { View, StyleSheet, Platform } from 'react-native';
import { useAds } from '../context/AdContext';

export default function AdBanner({ position = 'bottom', style }) {
  const { BannerAd, BannerAdSize, getBannerAdUnitId, isPremium } = useAds();

  if (isPremium || !getBannerAdUnitId()) {
    return null;
  }

  // Skip ads if BannerAd or BannerAdSize not available (Expo Go)
  if (!BannerAd || !BannerAdSize) {
    console.log('AdBanner: BannerAd components not available');
    return null;
  }

  const adUnitId = getBannerAdUnitId();

  // Skip ads in web environment
  if (Platform.OS === 'web') {
    return null;
  }

  return (
    <View style={[styles.container, position === 'top' ? styles.top : styles.bottom, style]}>
      <BannerAd
        unitId={adUnitId}
        size={BannerAdSize.ANCHORED_ADAPTIVE_BANNER}
        requestOptions={{
          requestNonPersonalizedAdsOnly: true,
        }}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    alignItems: 'center',
    backgroundColor: '#0a0118',
    paddingVertical: 5,
  },
  top: {
    borderBottomWidth: 1,
    borderBottomColor: '#2d1f4e',
  },
  bottom: {
    borderTopWidth: 1,
    borderTopColor: '#2d1f4e',
  },
});