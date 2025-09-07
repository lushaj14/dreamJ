import React, { createContext, useContext, useState, useEffect } from 'react';
import { Platform } from 'react-native';
import { usePremium } from './PremiumContext';

const AdContext = createContext({});

// Default test IDs for web/development
const DEFAULT_TEST_IDS = {
  BANNER: 'ca-app-pub-3940256099942544/6300978111',
  INTERSTITIAL: 'ca-app-pub-3940256099942544/1033173712',
  REWARDED: 'ca-app-pub-3940256099942544/5224354917',
  NATIVE_ADVANCED: 'ca-app-pub-3940256099942544/2247696110',
};

// Test ad unit IDs (will be replaced with real ones in production)
const getAdUnitIds = (TestIds) => ({
  ios: {
    banner: __DEV__ && TestIds?.BANNER ? TestIds.BANNER : 'ca-app-pub-3940256099942544/2934735716',
    interstitial: __DEV__ && TestIds?.INTERSTITIAL ? TestIds.INTERSTITIAL : 'ca-app-pub-3940256099942544/4411468910',
    rewarded: __DEV__ && TestIds?.REWARDED ? TestIds.REWARDED : 'ca-app-pub-3940256099942544/1712485313',
    native: __DEV__ && TestIds?.NATIVE_ADVANCED ? TestIds.NATIVE_ADVANCED : 'ca-app-pub-3940256099942544/3986624511',
  },
  android: {
    banner: __DEV__ && TestIds?.BANNER ? TestIds.BANNER : 'ca-app-pub-3940256099942544/6300978111',
    interstitial: __DEV__ && TestIds?.INTERSTITIAL ? TestIds.INTERSTITIAL : 'ca-app-pub-3940256099942544/1033173712',
    rewarded: __DEV__ && TestIds?.REWARDED ? TestIds.REWARDED : 'ca-app-pub-3940256099942544/5224354917',
    native: __DEV__ && TestIds?.NATIVE_ADVANCED ? TestIds.NATIVE_ADVANCED : 'ca-app-pub-3940256099942544/2247696110',
  },
});

export const AdProvider = ({ children }) => {
  const { isPremium } = usePremium();
  const [isInitialized, setIsInitialized] = useState(false);
  const [interstitialAd, setInterstitialAd] = useState(null);
  const [rewardedAd, setRewardedAd] = useState(null);
  const [adConsent, setAdConsent] = useState(true); // Will implement consent later
  const [interstitialLoaded, setInterstitialLoaded] = useState(false);
  const [rewardedLoaded, setRewardedLoaded] = useState(false);
  
  // AdMob modules (loaded dynamically)
  const [mobileAds, setMobileAds] = useState(null);
  const [BannerAd, setBannerAd] = useState(null);
  const [BannerAdSize, setBannerAdSize] = useState(null);
  const [InterstitialAd, setInterstitialAdClass] = useState(null);
  const [RewardedAd, setRewardedAdClass] = useState(null);
  const [AdEventType, setAdEventType] = useState(null);
  const [RewardedAdEventType, setRewardedAdEventType] = useState(null);
  const [TestIds, setTestIds] = useState(null);

  // Load AdMob modules dynamically
  // TEMP: Skip loading for Expo Go compatibility
  useEffect(() => {
    // TEMP: Disable for Expo Go
    return;
    
    if (Platform.OS !== 'web' && !isPremium) {
      import('react-native-google-mobile-ads').then(AdMobModule => {
        setMobileAds(() => AdMobModule.default);
        setBannerAd(() => AdMobModule.BannerAd);
        setBannerAdSize(() => AdMobModule.BannerAdSize);
        setInterstitialAdClass(() => AdMobModule.InterstitialAd);
        setRewardedAdClass(() => AdMobModule.RewardedAd);
        setAdEventType(() => AdMobModule.AdEventType);
        setRewardedAdEventType(() => AdMobModule.RewardedAdEventType);
        setTestIds(() => AdMobModule.TestIds);
      }).catch(error => {
        console.error('Error loading AdMob modules:', error);
      });
    }
  }, [isPremium]);

  // Initialize Mobile Ads SDK
  useEffect(() => {
    const initializeAds = async () => {
      if (Platform.OS === 'web' || !mobileAds) {
        console.log('AdMob not available on web');
        return;
      }
      
      try {
        await mobileAds().initialize();
        setIsInitialized(true);
        console.log('AdMob initialized');
      } catch (error) {
        console.error('AdMob initialization error:', error);
      }
    };

    if (!isPremium && mobileAds) {
      initializeAds();
    }
  }, [isPremium, mobileAds]);

  // Setup Interstitial Ad
  useEffect(() => {
    if (!isInitialized || isPremium || Platform.OS === 'web' || !InterstitialAd || !AdEventType || !TestIds) return;

    const platform = Platform.OS;
    const adUnitIds = getAdUnitIds(TestIds);
    const adUnitId = adUnitIds[platform].interstitial;
    
    const ad = InterstitialAd.createForAdRequest(adUnitId);
    
    const unsubscribeLoaded = ad.addAdEventListener(AdEventType.LOADED, () => {
      setInterstitialLoaded(true);
      console.log('Interstitial ad loaded');
    });

    const unsubscribeError = ad.addAdEventListener(AdEventType.ERROR, (error) => {
      console.error('Interstitial ad error:', error);
      setInterstitialLoaded(false);
    });

    const unsubscribeClosed = ad.addAdEventListener(AdEventType.CLOSED, () => {
      setInterstitialLoaded(false);
      // Load next ad
      ad.load();
    });

    // Load the ad
    ad.load();
    setInterstitialAd(ad);

    return () => {
      unsubscribeLoaded();
      unsubscribeError();
      unsubscribeClosed();
    };
  }, [isInitialized, isPremium, InterstitialAd, AdEventType, TestIds]);

  // Setup Rewarded Ad
  useEffect(() => {
    if (!isInitialized || isPremium || Platform.OS === 'web' || !RewardedAd || !RewardedAdEventType || !TestIds) return;

    const platform = Platform.OS;
    const adUnitIds = getAdUnitIds(TestIds);
    const adUnitId = adUnitIds[platform].rewarded;
    
    const ad = RewardedAd.createForAdRequest(adUnitId);
    
    const unsubscribeLoaded = ad.addAdEventListener(RewardedAdEventType.LOADED, () => {
      setRewardedLoaded(true);
      console.log('Rewarded ad loaded');
    });

    const unsubscribeError = ad.addAdEventListener(RewardedAdEventType.ERROR, (error) => {
      console.error('Rewarded ad error:', error);
      setRewardedLoaded(false);
    });

    const unsubscribeEarned = ad.addAdEventListener(
      RewardedAdEventType.EARNED_REWARD,
      (reward) => {
        console.log('User earned reward:', reward);
      }
    );

    // Load the ad
    ad.load();
    setRewardedAd(ad);

    return () => {
      unsubscribeLoaded();
      unsubscribeError();
      unsubscribeEarned();
    };
  }, [isInitialized, isPremium, RewardedAd, RewardedAdEventType, TestIds]);

  const showInterstitialAd = async () => {
    if (isPremium || !interstitialLoaded || !interstitialAd) {
      console.log('Interstitial not available');
      return false;
    }

    try {
      await interstitialAd.show();
      return true;
    } catch (error) {
      console.error('Error showing interstitial:', error);
      return false;
    }
  };

  const showRewardedAd = async () => {
    if (isPremium || !rewardedLoaded || !rewardedAd) {
      console.log('Rewarded ad not available');
      return null;
    }

    try {
      const reward = await rewardedAd.show();
      return reward;
    } catch (error) {
      console.error('Error showing rewarded ad:', error);
      return null;
    }
  };

  const getBannerAdUnitId = () => {
    if (isPremium || Platform.OS === 'web') return null;
    const platform = Platform.OS;
    const adUnitIds = getAdUnitIds(TestIds);
    return adUnitIds[platform]?.banner || DEFAULT_TEST_IDS.BANNER;
  };

  const getNativeAdUnitId = () => {
    if (isPremium || Platform.OS === 'web') return null;
    const platform = Platform.OS;
    const adUnitIds = getAdUnitIds(TestIds);
    return adUnitIds[platform]?.native || DEFAULT_TEST_IDS.NATIVE_ADVANCED;
  };

  const value = {
    isInitialized,
    isPremium,
    showInterstitialAd,
    showRewardedAd,
    getBannerAdUnitId,
    getNativeAdUnitId,
    BannerAd,
    BannerAdSize: BannerAdSize || null, // Null check for Expo Go
    adConsent,
  };

  return <AdContext.Provider value={value}>{children}</AdContext.Provider>;
};

export const useAds = () => {
  const context = useContext(AdContext);
  if (!context) {
    throw new Error('useAds must be used within an AdProvider');
  }
  return context;
};