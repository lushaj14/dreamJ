import { create } from 'zustand';
import { persist } from 'zustand/middleware';
import { 
  AdConfig, 
  ConsentStatus, 
  SessionAdMetrics, 
  FrequencyCapState, 
  AdLoadState, 
  AdEvent,
  AdPlacement,
  HouseAdCampaign 
} from '../model/types';

interface AdsState {
  // Configuration
  config: AdConfig | null;
  configLastFetched: number;
  configVersion: string;

  // Consent & Privacy
  consentStatus: ConsentStatus;
  isConsentDialogVisible: boolean;
  attPromptShown: boolean;

  // Session & Frequency Management
  sessionMetrics: SessionAdMetrics;
  frequencyCapState: Record<AdPlacement, FrequencyCapState>;
  sessionId: string;

  // Ad Load States
  loadStates: Record<string, AdLoadState>;

  // House Ads
  activeHouseAd: HouseAdCampaign | null;
  houseAdDismissed: string[]; // dismissed campaign IDs

  // Metrics Buffer (for batching events)
  pendingEvents: AdEvent[];
  lastEventSync: number;

  // Premium Status
  isPremium: boolean;
  
  // Actions
  setConfig: (config: AdConfig) => void;
  updateConsentStatus: (status: Partial<ConsentStatus>) => void;
  setConsentDialogVisible: (visible: boolean) => void;
  setAttPromptShown: (shown: boolean) => void;
  incrementSessionMetric: (metric: keyof SessionAdMetrics) => void;
  updateFrequencyCap: (placement: AdPlacement, updates: Partial<FrequencyCapState>) => void;
  setAdLoadState: (adId: string, state: Partial<AdLoadState>) => void;
  addEvent: (event: AdEvent) => void;
  clearPendingEvents: () => void;
  setActiveHouseAd: (campaign: HouseAdCampaign | null) => void;
  dismissHouseAd: (campaignId: string) => void;
  setPremiumStatus: (isPremium: boolean) => void;
  resetSession: () => void;
  resetDailyLimits: () => void;
}

const initialSessionMetrics: SessionAdMetrics = {
  totalImpressions: 0,
  interstitialShown: 0,
  bannerImpressions: 0,
  nativeImpressions: 0,
  rewardsEarned: 0,
  startTime: Date.now(),
  lastAdShown: 0,
};

const initialConsentStatus: ConsentStatus = {
  hasConsent: false,
  gdprConsent: null,
  ccpaConsent: null,
  attStatus: null,
  lastUpdated: 0,
  version: '1.0.0',
};

const createInitialFrequencyCapState = (): FrequencyCapState => ({
  dailyCount: 0,
  sessionCount: 0,
  lastReset: Date.now(),
  consecutiveCount: 0,
  inBurnoutCooldown: false,
  cooldownUntil: 0,
});

const generateSessionId = () => {
  return `session_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`;
};

export const useAdsStore = create<AdsState>()(
  persist(
    (set, get) => ({
      // Initial State
      config: null,
      configLastFetched: 0,
      configVersion: '0.0.0',
      
      consentStatus: initialConsentStatus,
      isConsentDialogVisible: false,
      attPromptShown: false,
      
      sessionMetrics: initialSessionMetrics,
      frequencyCapState: {} as Record<AdPlacement, FrequencyCapState>,
      sessionId: generateSessionId(),
      
      loadStates: {},
      
      activeHouseAd: null,
      houseAdDismissed: [],
      
      pendingEvents: [],
      lastEventSync: 0,
      
      isPremium: false,

      // Actions
      setConfig: (config: AdConfig) => {
        set({
          config,
          configLastFetched: Date.now(),
          configVersion: config.version,
        });
      },

      updateConsentStatus: (status: Partial<ConsentStatus>) => {
        set((state) => ({
          consentStatus: {
            ...state.consentStatus,
            ...status,
            lastUpdated: Date.now(),
          },
        }));
      },

      setConsentDialogVisible: (visible: boolean) => {
        set({ isConsentDialogVisible: visible });
      },

      setAttPromptShown: (shown: boolean) => {
        set({ attPromptShown: shown });
      },

      incrementSessionMetric: (metric: keyof SessionAdMetrics) => {
        set((state) => ({
          sessionMetrics: {
            ...state.sessionMetrics,
            [metric]: state.sessionMetrics[metric] + 1,
            lastAdShown: Date.now(),
          },
        }));
      },

      updateFrequencyCap: (placement: AdPlacement, updates: Partial<FrequencyCapState>) => {
        set((state) => ({
          frequencyCapState: {
            ...state.frequencyCapState,
            [placement]: {
              ...state.frequencyCapState[placement] || createInitialFrequencyCapState(),
              ...updates,
            },
          },
        }));
      },

      setAdLoadState: (adId: string, state: Partial<AdLoadState>) => {
        set((prevState) => ({
          loadStates: {
            ...prevState.loadStates,
            [adId]: {
              ...prevState.loadStates[adId] || {
                isLoaded: false,
                isLoading: false,
                error: null,
                lastLoadAttempt: 0,
                retryCount: 0,
              },
              ...state,
            },
          },
        }));
      },

      addEvent: (event: AdEvent) => {
        set((state) => ({
          pendingEvents: [...state.pendingEvents, event],
        }));
      },

      clearPendingEvents: () => {
        set({ pendingEvents: [], lastEventSync: Date.now() });
      },

      setActiveHouseAd: (campaign: HouseAdCampaign | null) => {
        set({ activeHouseAd: campaign });
      },

      dismissHouseAd: (campaignId: string) => {
        set((state) => ({
          houseAdDismissed: [...state.houseAdDismissed, campaignId],
          activeHouseAd: state.activeHouseAd?.id === campaignId ? null : state.activeHouseAd,
        }));
      },

      setPremiumStatus: (isPremium: boolean) => {
        set({ isPremium });
      },

      resetSession: () => {
        set({
          sessionMetrics: initialSessionMetrics,
          sessionId: generateSessionId(),
          frequencyCapState: {},
        });
      },

      resetDailyLimits: () => {
        const now = Date.now();
        set((state) => {
          const updatedFrequencyCapState = { ...state.frequencyCapState };
          
          Object.keys(updatedFrequencyCapState).forEach((placement) => {
            const placementKey = placement as AdPlacement;
            updatedFrequencyCapState[placementKey] = {
              ...updatedFrequencyCapState[placementKey],
              dailyCount: 0,
              lastReset: now,
              consecutiveCount: 0,
              inBurnoutCooldown: false,
              cooldownUntil: 0,
            };
          });
          
          return { frequencyCapState: updatedFrequencyCapState };
        });
      },
    }),
    {
      name: 'dreamjournal-ads-store',
      partialize: (state) => ({
        consentStatus: state.consentStatus,
        attPromptShown: state.attPromptShown,
        frequencyCapState: state.frequencyCapState,
        houseAdDismissed: state.houseAdDismissed,
        configVersion: state.configVersion,
        configLastFetched: state.configLastFetched,
        isPremium: state.isPremium,
      }),
    }
  )
);

// Selectors
export const useAdConfig = () => useAdsStore((state) => state.config);
export const useConsentStatus = () => useAdsStore((state) => state.consentStatus);
export const useSessionMetrics = () => useAdsStore((state) => state.sessionMetrics);
export const useFrequencyCapState = (placement: AdPlacement) => 
  useAdsStore((state) => state.frequencyCapState[placement]);
export const useAdLoadState = (adId: string) => 
  useAdsStore((state) => state.loadStates[adId]);
export const useIsPremium = () => useAdsStore((state) => state.isPremium);
export const useActiveHouseAd = () => useAdsStore((state) => state.activeHouseAd);