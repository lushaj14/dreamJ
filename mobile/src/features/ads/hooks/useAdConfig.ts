import { useQuery, useMutation } from '@tanstack/react-query';
import { useState, useEffect } from 'react';
import Constants from 'expo-constants';

import { apiClient } from '@/api/client';
import { storage } from '@/lib/storage';
import { AdConfig, AdEvent } from '../model/types';

const AD_CONFIG_KEY = 'ad_config';
const AD_EVENTS_KEY = 'ad_events';
const LAST_AD_FETCH_KEY = 'last_ad_fetch';

// Default configuration for development
const DEFAULT_AD_CONFIG: AdConfig = {
  enabled: Constants.expoConfig?.extra?.adsEnabled === 'true',
  placements: {
    banner: {
      enabled: true,
      positions: ['bottom'],
      refreshInterval: 60,
    },
    native: {
      enabled: true,
      frequency: 8,
      maxPerSession: 3,
    },
    interstitial: {
      enabled: true,
      frequency: 3,
      maxPerDay: 2,
      minimumInterval: 300, // 5 minutes
    },
    rewarded: {
      enabled: true,
      maxPerDay: 3,
      rewards: [
        {
          type: 'premium_preview',
          description: 'Premium analiz önizlemesi',
          value: 1,
        },
        {
          type: 'watermark_removal',
          description: 'Tek rüya için watermark kaldırma',
          value: 1,
        },
      ],
    },
  },
  frequency: {
    sessionCap: 5,
    dailyCap: 10,
    minimumInterval: 60,
  },
  providers: [
    {
      name: 'admob',
      enabled: true,
      priority: 1,
      config: {},
    },
  ],
};

export function useAdConfig() {
  const [cachedConfig, setCachedConfig] = useState<AdConfig | null>(null);

  // Load cached config on mount
  useEffect(() => {
    const cached = storage.getString(AD_CONFIG_KEY);
    if (cached) {
      try {
        setCachedConfig(JSON.parse(cached));
      } catch (error) {
        console.error('Failed to parse cached ad config:', error);
        setCachedConfig(DEFAULT_AD_CONFIG);
      }
    } else {
      setCachedConfig(DEFAULT_AD_CONFIG);
    }
  }, []);

  // Fetch remote configuration
  const { data: remoteConfig, isError } = useQuery({
    queryKey: ['ad-config'],
    queryFn: async (): Promise<AdConfig> => {
      const response = await apiClient.get('/ads/config');
      return response.data.data;
    },
    staleTime: 1000 * 60 * 30, // 30 minutes
    gcTime: 1000 * 60 * 60, // 1 hour
    retry: 1,
    onSuccess: (data) => {
      // Cache the remote config
      storage.set(AD_CONFIG_KEY, JSON.stringify(data));
      storage.set(LAST_AD_FETCH_KEY, Date.now().toString());
      setCachedConfig(data);
    },
    onError: (error) => {
      console.warn('Failed to fetch ad config, using cached or default:', error);
    },
  });

  // Use remote config if available, otherwise use cached or default
  const config = remoteConfig || cachedConfig || DEFAULT_AD_CONFIG;

  // Check if ads are enabled
  const isEnabled = config.enabled && !__DEV__;

  // Track ad events
  const trackAdEvent = (event: AdEvent) => {
    try {
      const existingEvents = storage.getString(AD_EVENTS_KEY);
      const events: AdEvent[] = existingEvents ? JSON.parse(existingEvents) : [];
      
      events.push(event);
      
      // Keep only last 100 events to prevent storage bloat
      const recentEvents = events.slice(-100);
      storage.set(AD_EVENTS_KEY, JSON.stringify(recentEvents));
      
      // Log event for debugging
      if (__DEV__) {
        console.log('Ad Event:', event);
      }
    } catch (error) {
      console.error('Failed to track ad event:', error);
    }
  };

  // Send ad events to analytics
  const syncAdEventsMutation = useMutation({
    mutationFn: async (events: AdEvent[]) => {
      await apiClient.post('/ads/events', { events });
    },
    onSuccess: () => {
      // Clear synced events
      storage.delete(AD_EVENTS_KEY);
    },
  });

  // Check frequency caps
  const canShowAd = (adType: keyof AdConfig['placements']): boolean => {
    if (!isEnabled) return false;

    try {
      const events = storage.getString(AD_EVENTS_KEY);
      if (!events) return true;

      const parsedEvents: AdEvent[] = JSON.parse(events);
      const now = Date.now();
      const oneDayAgo = now - 24 * 60 * 60 * 1000;
      
      // Filter events for this ad type in the last day
      const recentEvents = parsedEvents.filter(
        event => 
          event.adType === adType && 
          event.timestamp > oneDayAgo &&
          event.type === 'impression'
      );

      const placementConfig = config.placements[adType];
      
      // Check specific ad type limits
      if ('maxPerDay' in placementConfig) {
        return recentEvents.length < placementConfig.maxPerDay;
      }
      
      if ('maxPerSession' in placementConfig) {
        // For session-based limits, check events from last hour
        const oneHourAgo = now - 60 * 60 * 1000;
        const sessionEvents = recentEvents.filter(
          event => event.timestamp > oneHourAgo
        );
        return sessionEvents.length < placementConfig.maxPerSession;
      }
      
      return true;
    } catch (error) {
      console.error('Error checking ad frequency:', error);
      return false;
    }
  };

  // Check minimum interval between ads
  const canShowAdWithInterval = (adType: keyof AdConfig['placements']): boolean => {
    if (!canShowAd(adType)) return false;

    try {
      const events = storage.getString(AD_EVENTS_KEY);
      if (!events) return true;

      const parsedEvents: AdEvent[] = JSON.parse(events);
      const now = Date.now();
      
      // Find last impression for this ad type
      const lastImpression = parsedEvents
        .filter(event => event.adType === adType && event.type === 'impression')
        .sort((a, b) => b.timestamp - a.timestamp)[0];

      if (!lastImpression) return true;

      const placementConfig = config.placements[adType];
      const minInterval = ('minimumInterval' in placementConfig ? 
        placementConfig.minimumInterval : config.frequency.minimumInterval) * 1000;

      return now - lastImpression.timestamp >= minInterval;
    } catch (error) {
      console.error('Error checking ad interval:', error);
      return false;
    }
  };

  return {
    config,
    isEnabled,
    isLoading: !cachedConfig,
    error: isError,
    trackAdEvent,
    canShowAd,
    canShowAdWithInterval,
    syncEvents: syncAdEventsMutation.mutate,
  };
}