import React, { createContext, useContext, useState, useEffect } from 'react';
import AsyncStorage from '@react-native-async-storage/async-storage';

const PremiumContext = createContext({});

export const PremiumProvider = ({ children }) => {
  const [isPremium, setIsPremium] = useState(false);
  const [subscription, setSubscription] = useState(null);
  const [loading, setLoading] = useState(true);

  // Premium features limits for free users
  const freeLimits = {
    monthlyDreams: 10,
    dailyAnalysis: 1,
    shareCards: 3,
    advancedInsights: false,
    noAds: false,
    unlimitedStorage: false,
    prioritySupport: false,
  };

  const premiumFeatures = {
    monthlyDreams: -1, // Unlimited
    dailyAnalysis: -1, // Unlimited
    shareCards: -1, // Unlimited
    advancedInsights: true,
    noAds: true,
    unlimitedStorage: true,
    prioritySupport: true,
  };

  useEffect(() => {
    checkPremiumStatus();
  }, []);

  const checkPremiumStatus = async () => {
    try {
      const premiumData = await AsyncStorage.getItem('premiumStatus');
      if (premiumData) {
        const parsed = JSON.parse(premiumData);
        setIsPremium(parsed.isPremium);
        setSubscription(parsed.subscription);
      }
    } catch (error) {
      console.error('Error checking premium status:', error);
    } finally {
      setLoading(false);
    }
  };

  const subscribeToPremium = async (plan = 'monthly') => {
    try {
      // In production, this would handle the actual purchase flow
      // For now, we'll simulate it
      const subscriptionData = {
        plan,
        startDate: new Date().toISOString(),
        expiryDate: plan === 'monthly' 
          ? new Date(Date.now() + 30 * 24 * 60 * 60 * 1000).toISOString()
          : new Date(Date.now() + 365 * 24 * 60 * 60 * 1000).toISOString(),
        price: plan === 'monthly' ? '₺49.99' : '₺399.99',
      };

      await AsyncStorage.setItem('premiumStatus', JSON.stringify({
        isPremium: true,
        subscription: subscriptionData,
      }));

      setIsPremium(true);
      setSubscription(subscriptionData);
      
      return { success: true };
    } catch (error) {
      console.error('Subscription error:', error);
      return { success: false, error: error.message };
    }
  };

  const cancelSubscription = async () => {
    try {
      await AsyncStorage.removeItem('premiumStatus');
      setIsPremium(false);
      setSubscription(null);
      return { success: true };
    } catch (error) {
      console.error('Cancel subscription error:', error);
      return { success: false, error: error.message };
    }
  };

  const checkFeatureLimit = async (feature) => {
    if (isPremium) return { allowed: true };

    const limits = freeLimits[feature];
    if (limits === false) return { allowed: false, reason: 'premium_only' };
    if (limits === -1) return { allowed: true };

    // Check usage for limited features
    const usage = await getFeatureUsage(feature);
    if (usage >= limits) {
      return { 
        allowed: false, 
        reason: 'limit_reached',
        limit: limits,
        usage,
      };
    }

    return { allowed: true, remaining: limits - usage };
  };

  const getFeatureUsage = async (feature) => {
    try {
      const key = `usage_${feature}_${new Date().toISOString().split('T')[0]}`;
      const usage = await AsyncStorage.getItem(key);
      return usage ? parseInt(usage) : 0;
    } catch (error) {
      console.error('Error getting feature usage:', error);
      return 0;
    }
  };

  const incrementFeatureUsage = async (feature) => {
    try {
      const key = `usage_${feature}_${new Date().toISOString().split('T')[0]}`;
      const currentUsage = await getFeatureUsage(feature);
      await AsyncStorage.setItem(key, (currentUsage + 1).toString());
    } catch (error) {
      console.error('Error incrementing feature usage:', error);
    }
  };

  const value = {
    isPremium,
    subscription,
    loading,
    freeLimits,
    premiumFeatures,
    subscribeToPremium,
    cancelSubscription,
    checkFeatureLimit,
    incrementFeatureUsage,
  };

  return (
    <PremiumContext.Provider value={value}>
      {children}
    </PremiumContext.Provider>
  );
};

export const usePremium = () => {
  const context = useContext(PremiumContext);
  if (!context) {
    throw new Error('usePremium must be used within a PremiumProvider');
  }
  return context;
};