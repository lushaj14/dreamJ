import { useEffect, useState, useCallback } from 'react';
import { Platform, Alert } from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { requestTrackingPermissionsAsync, getTrackingPermissionsAsync } from 'expo-tracking-transparency';
import { useAdsStore } from '../store/ads.slice';
import { ConsentStatus } from '../model/types';
import { getDeviceRegion, isGDPRRegion, isCCPARegion } from '../utils/consentUtils';

const CONSENT_STORAGE_KEY = '@dreamjournal/ads-consent';
const CONSENT_VERSION = '1.0.0';
const ATT_PRE_SCREEN_SHOWN_KEY = '@dreamjournal/att-pre-screen-shown';

interface UseAdConsentReturn {
  consentStatus: ConsentStatus;
  isConsentRequired: boolean;
  isConsentDialogVisible: boolean;
  isLoading: boolean;
  showConsentDialog: () => void;
  hideConsentDialog: () => void;
  updateGDPRConsent: (consent: boolean) => Promise<void>;
  updateCCPAConsent: (consent: boolean) => Promise<void>;
  requestATTPermission: () => Promise<void>;
  showATTPreScreen: () => Promise<void>;
  checkConsentRequirement: () => Promise<void>;
  resetConsent: () => Promise<void>;
}

export const useAdConsent = (): UseAdConsentReturn => {
  const {
    consentStatus,
    isConsentDialogVisible,
    attPromptShown,
    updateConsentStatus,
    setConsentDialogVisible,
    setAttPromptShown,
  } = useAdsStore();

  const [isLoading, setIsLoading] = useState(false);
  const [deviceRegion, setDeviceRegion] = useState<string>('');

  // Load consent status from storage on mount
  useEffect(() => {
    loadConsentFromStorage();
    initializeDeviceRegion();
  }, []);

  const initializeDeviceRegion = async () => {
    try {
      const region = await getDeviceRegion();
      setDeviceRegion(region);
    } catch (error) {
      console.warn('Failed to get device region:', error);
    }
  };

  const loadConsentFromStorage = async () => {
    try {
      setIsLoading(true);
      const stored = await AsyncStorage.getItem(CONSENT_STORAGE_KEY);
      
      if (stored) {
        const parsedConsent: ConsentStatus = JSON.parse(stored);
        
        // Check if consent version is outdated
        if (parsedConsent.version !== CONSENT_VERSION) {
          await resetConsent();
          return;
        }
        
        updateConsentStatus(parsedConsent);
      }
    } catch (error) {
      console.error('Failed to load consent from storage:', error);
    } finally {
      setIsLoading(false);
    }
  };

  const saveConsentToStorage = async (consent: ConsentStatus) => {
    try {
      await AsyncStorage.setItem(CONSENT_STORAGE_KEY, JSON.stringify(consent));
    } catch (error) {
      console.error('Failed to save consent to storage:', error);
    }
  };

  const isConsentRequired = 
    isGDPRRegion(deviceRegion) || 
    isCCPARegion(deviceRegion) || 
    Platform.OS === 'ios';

  const checkConsentRequirement = useCallback(async () => {
    if (!isConsentRequired) return;

    const now = Date.now();
    const consentAge = now - consentStatus.lastUpdated;
    const thirtyDaysMs = 30 * 24 * 60 * 60 * 1000; // 30 days

    // Show consent if never given or older than 30 days
    if (!consentStatus.hasConsent || consentAge > thirtyDaysMs) {
      setConsentDialogVisible(true);
    }
  }, [isConsentRequired, consentStatus, setConsentDialogVisible]);

  const showConsentDialog = useCallback(() => {
    setConsentDialogVisible(true);
  }, [setConsentDialogVisible]);

  const hideConsentDialog = useCallback(() => {
    setConsentDialogVisible(false);
  }, [setConsentDialogVisible]);

  const updateGDPRConsent = useCallback(async (consent: boolean) => {
    const updatedStatus: Partial<ConsentStatus> = {
      gdprConsent: consent,
      hasConsent: consent,
      lastUpdated: Date.now(),
      version: CONSENT_VERSION,
    };

    if (consent) {
      // Generate consent string (IAB format would be more complex in production)
      updatedStatus.consentString = `gdpr_consent_${Date.now()}_${consent ? '1' : '0'}`;
    }

    updateConsentStatus(updatedStatus);
    await saveConsentToStorage({ ...consentStatus, ...updatedStatus });
  }, [consentStatus, updateConsentStatus]);

  const updateCCPAConsent = useCallback(async (consent: boolean) => {
    const updatedStatus: Partial<ConsentStatus> = {
      ccpaConsent: consent,
      hasConsent: consent,
      lastUpdated: Date.now(),
      version: CONSENT_VERSION,
    };

    updateConsentStatus(updatedStatus);
    await saveConsentToStorage({ ...consentStatus, ...updatedStatus });
  }, [consentStatus, updateConsentStatus]);

  const showATTPreScreen = useCallback(async () => {
    if (Platform.OS !== 'ios') return;
    
    const preScreenShown = await AsyncStorage.getItem(ATT_PRE_SCREEN_SHOWN_KEY);
    if (preScreenShown || attPromptShown) return;

    return new Promise<void>((resolve) => {
      Alert.alert(
        'Kişiselleştirilmiş Reklamlar',
        'DreamJournal, size daha ilginç reklamlar gösterebilmek için uygulamalar ve web sitelerindeki aktivitenizi takip etmek istiyor. Bu veriler yalnızca reklam deneyiminizi iyileştirmek için kullanılır.',
        [
          {
            text: 'Şimdi Değil',
            style: 'cancel',
            onPress: () => {
              setAttPromptShown(true);
              AsyncStorage.setItem(ATT_PRE_SCREEN_SHOWN_KEY, 'true');
              resolve();
            },
          },
          {
            text: 'Devam Et',
            onPress: async () => {
              setAttPromptShown(true);
              await AsyncStorage.setItem(ATT_PRE_SCREEN_SHOWN_KEY, 'true');
              await requestATTPermission();
              resolve();
            },
          },
        ],
        { cancelable: false }
      );
    });
  }, [attPromptShown, setAttPromptShown]);

  const requestATTPermission = useCallback(async () => {
    if (Platform.OS !== 'ios') return;

    try {
      const { status: currentStatus } = await getTrackingPermissionsAsync();
      
      if (currentStatus === 'undetermined') {
        const { status } = await requestTrackingPermissionsAsync();
        
        const updatedStatus: Partial<ConsentStatus> = {
          attStatus: status,
          hasConsent: status === 'granted',
          lastUpdated: Date.now(),
          version: CONSENT_VERSION,
        };

        updateConsentStatus(updatedStatus);
        await saveConsentToStorage({ ...consentStatus, ...updatedStatus });
      } else {
        const updatedStatus: Partial<ConsentStatus> = {
          attStatus: currentStatus,
          hasConsent: currentStatus === 'granted',
          lastUpdated: Date.now(),
          version: CONSENT_VERSION,
        };

        updateConsentStatus(updatedStatus);
        await saveConsentToStorage({ ...consentStatus, ...updatedStatus });
      }
    } catch (error) {
      console.error('ATT permission request failed:', error);
    }
  }, [consentStatus, updateConsentStatus]);

  const resetConsent = useCallback(async () => {
    try {
      await AsyncStorage.removeItem(CONSENT_STORAGE_KEY);
      await AsyncStorage.removeItem(ATT_PRE_SCREEN_SHOWN_KEY);
      
      const resetStatus: ConsentStatus = {
        hasConsent: false,
        gdprConsent: null,
        ccpaConsent: null,
        attStatus: null,
        lastUpdated: 0,
        version: CONSENT_VERSION,
      };
      
      updateConsentStatus(resetStatus);
      setAttPromptShown(false);
    } catch (error) {
      console.error('Failed to reset consent:', error);
    }
  }, [updateConsentStatus, setAttPromptShown]);

  return {
    consentStatus,
    isConsentRequired,
    isConsentDialogVisible,
    isLoading,
    showConsentDialog,
    hideConsentDialog,
    updateGDPRConsent,
    updateCCPAConsent,
    requestATTPermission,
    showATTPreScreen,
    checkConsentRequirement,
    resetConsent,
  };
};