import { useEffect, useCallback } from 'react';
import { useQuery, useMutation } from '@tanstack/react-query';
import { useAdsStore } from '../store/ads.slice';
import { AdConfig, AdEvent } from '../model/types';
import { apiClient } from '../../../shared/lib/api';

const AD_CONFIG_CACHE_DURATION = 5 * 60 * 1000; // 5 minutes
const EVENT_BATCH_SIZE = 10;
const EVENT_SYNC_INTERVAL = 30 * 1000; // 30 seconds

interface UseAdRemoteConfigReturn {
  config: AdConfig | null;
  isLoading: boolean;
  isError: boolean;
  error: Error | null;
  refetchConfig: () => Promise<void>;
  sendAdEvent: (event: Omit<AdEvent, 'timestamp' | 'sessionId'>) => Promise<void>;
  syncPendingEvents: () => Promise<void>;
}

export const useAdRemoteConfig = (): UseAdRemoteConfigReturn => {
  const {
    config,
    configLastFetched,
    sessionId,
    pendingEvents,
    setConfig,
    addEvent,
    clearPendingEvents,
  } = useAdsStore();

  // Fetch ad configuration from backend
  const {
    data: remoteConfig,
    isLoading,
    isError,
    error,
    refetch: refetchQuery,
  } = useQuery({
    queryKey: ['adConfig'],
    queryFn: async (): Promise<AdConfig> => {
      const response = await apiClient.get('/ads/config');
      return response.data;
    },
    enabled: shouldFetchConfig(),
    staleTime: AD_CONFIG_CACHE_DURATION,
    gcTime: AD_CONFIG_CACHE_DURATION * 2, // renamed from cacheTime to gcTime
    retry: 3,
    retryDelay: (attemptIndex) => Math.min(1000 * 2 ** attemptIndex, 30000),
  });

  // Mutation for sending ad events
  const eventMutation = useMutation({
    mutationFn: async (events: AdEvent[]) => {
      const response = await apiClient.post('/ads/event', { events });
      return response.data;
    },
    onSuccess: () => {
      clearPendingEvents();
    },
    onError: (error) => {
      console.error('Failed to sync ad events:', error);
    },
    retry: 2,
    retryDelay: 5000,
  });

  // Check if we should fetch config based on cache age
  function shouldFetchConfig(): boolean {
    if (!config) return true;
    
    const now = Date.now();
    const cacheAge = now - configLastFetched;
    return cacheAge > AD_CONFIG_CACHE_DURATION;
  }

  // Update local config when remote config changes
  useEffect(() => {
    if (remoteConfig && (!config || remoteConfig.version !== config.version)) {
      setConfig(remoteConfig);
    }
  }, [remoteConfig, config, setConfig]);

  // Auto-sync pending events
  useEffect(() => {
    const syncEvents = () => {
      if (pendingEvents.length >= EVENT_BATCH_SIZE) {
        syncPendingEvents();
      }
    };

    const interval = setInterval(syncEvents, EVENT_SYNC_INTERVAL);
    return () => clearInterval(interval);
  }, [pendingEvents.length]);

  // Sync events before app goes to background
  useEffect(() => {
    const handleAppStateChange = (nextAppState: string) => {
      if (nextAppState === 'background' && pendingEvents.length > 0) {
        syncPendingEvents();
      }
    };

    // Note: In a real app, you'd import AppState from 'react-native'
    // AppState.addEventListener('change', handleAppStateChange);
    
    // return () => {
    //   AppState.removeEventListener('change', handleAppStateChange);
    // };
  }, [pendingEvents.length]);

  const refetchConfig = useCallback(async () => {
    try {
      await refetchQuery();
    } catch (error) {
      console.error('Failed to refetch ad config:', error);
    }
  }, [refetchQuery]);

  const sendAdEvent = useCallback(async (eventData: Omit<AdEvent, 'timestamp' | 'sessionId'>) => {
    const event: AdEvent = {
      ...eventData,
      timestamp: Date.now(),
      sessionId,
    };

    addEvent(event);

    // If we have enough events, sync immediately
    if (pendingEvents.length + 1 >= EVENT_BATCH_SIZE) {
      await syncPendingEvents();
    }
  }, [addEvent, sessionId, pendingEvents.length]);

  const syncPendingEvents = useCallback(async () => {
    if (pendingEvents.length === 0) return;

    try {
      await eventMutation.mutateAsync([...pendingEvents]);
    } catch (error) {
      console.error('Failed to sync ad events:', error);
      // Events remain in pendingEvents for retry
    }
  }, [pendingEvents, eventMutation]);

  return {
    config,
    isLoading,
    isError,
    error: error as Error | null,
    refetchConfig,
    sendAdEvent,
    syncPendingEvents,
  };
};

// Helper hook for checking if ads are enabled
export const useAdsEnabled = () => {
  const { config } = useAdRemoteConfig();
  const { isPremium } = useAdsStore();
  
  return config?.enabled && !isPremium;
};

// Helper hook for getting placement config
export const usePlacementConfig = (placement: keyof AdConfig['placements']) => {
  const { config } = useAdRemoteConfig();
  
  return config?.placements[placement];
};

// Helper hook for frequency capping checks
export const useFrequencyCheck = () => {
  const { config } = useAdRemoteConfig();
  const { frequencyCapState, sessionMetrics } = useAdsStore();

  return useCallback((placement: string) => {
    if (!config) return false;

    const placementKey = placement as keyof typeof frequencyCapState;
    const capState = frequencyCapState[placementKey];
    
    if (!capState) return true; // Allow if no cap state exists

    const now = Date.now();
    
    // Check burnout cooldown
    if (capState.inBurnoutCooldown && now < capState.cooldownUntil) {
      return false;
    }

    // Check daily cap
    if (capState.dailyCount >= config.frequency.dailyCap) {
      return false;
    }

    // Check session cap
    if (capState.sessionCount >= config.frequency.sessionCap) {
      return false;
    }

    // Check minimum interval
    const timeSinceLastAd = now - sessionMetrics.lastAdShown;
    if (timeSinceLastAd < config.frequency.minimumInterval * 1000) {
      return false;
    }

    return true;
  }, [config, frequencyCapState, sessionMetrics]);
};