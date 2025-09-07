import { renderHook, act } from '@testing-library/react-hooks';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { useAdConsent } from '../hooks/useAdConsent';
import { useAdsStore } from '../store/ads.slice';
import * as consentUtils from '../utils/consentUtils';

// Mock dependencies
jest.mock('@react-native-async-storage/async-storage');
jest.mock('expo-tracking-transparency');
jest.mock('../store/ads.slice');
jest.mock('../utils/consentUtils');

const mockAsyncStorage = AsyncStorage as jest.Mocked<typeof AsyncStorage>;
const mockUseAdsStore = useAdsStore as jest.MockedFunction<typeof useAdsStore>;
const mockConsentUtils = consentUtils as jest.Mocked<typeof consentUtils>;

// Mock store actions
const mockStoreActions = {
  updateConsentStatus: jest.fn(),
  setConsentDialogVisible: jest.fn(),
  setAttPromptShown: jest.fn(),
};

// Mock initial consent status
const mockInitialConsentStatus = {
  hasConsent: false,
  gdprConsent: null,
  ccpaConsent: null,
  attStatus: null,
  lastUpdated: 0,
  version: '1.0.0',
};

describe('useAdConsent', () => {
  beforeEach(() => {
    jest.clearAllMocks();
    
    mockUseAdsStore.mockReturnValue({
      consentStatus: mockInitialConsentStatus,
      isConsentDialogVisible: false,
      attPromptShown: false,
      ...mockStoreActions,
    } as any);

    mockConsentUtils.getDeviceRegion.mockResolvedValue('US');
    mockConsentUtils.isGDPRRegion.mockReturnValue(false);
    mockConsentUtils.isCCPARegion.mockReturnValue(false);
  });

  it('initializes with default consent status', () => {
    const { result } = renderHook(() => useAdConsent());

    expect(result.current.consentStatus).toEqual(mockInitialConsentStatus);
    expect(result.current.isLoading).toBe(false);
  });

  it('loads consent from storage on mount', async () => {
    const storedConsent = {
      hasConsent: true,
      gdprConsent: true,
      ccpaConsent: null,
      attStatus: 'authorized',
      lastUpdated: Date.now(),
      version: '1.0.0',
    };

    mockAsyncStorage.getItem.mockResolvedValue(JSON.stringify(storedConsent));

    renderHook(() => useAdConsent());

    // Wait for async operations
    await act(async () => {
      await new Promise(resolve => setTimeout(resolve, 0));
    });

    expect(mockStoreActions.updateConsentStatus).toHaveBeenCalledWith(storedConsent);
  });

  it('resets consent when version is outdated', async () => {
    const outdatedConsent = {
      hasConsent: true,
      gdprConsent: true,
      ccpaConsent: null,
      attStatus: 'authorized',
      lastUpdated: Date.now(),
      version: '0.9.0', // Outdated version
    };

    mockAsyncStorage.getItem.mockResolvedValue(JSON.stringify(outdatedConsent));

    const { result } = renderHook(() => useAdConsent());

    await act(async () => {
      await result.current.resetConsent();
    });

    expect(mockAsyncStorage.removeItem).toHaveBeenCalled();
  });

  it('determines consent requirement based on region', () => {
    mockConsentUtils.isGDPRRegion.mockReturnValue(true);
    
    const { result } = renderHook(() => useAdConsent());

    expect(result.current.isConsentRequired).toBe(true);
  });

  it('updates GDPR consent correctly', async () => {
    const { result } = renderHook(() => useAdConsent());

    await act(async () => {
      await result.current.updateGDPRConsent(true);
    });

    expect(mockStoreActions.updateConsentStatus).toHaveBeenCalledWith(
      expect.objectContaining({
        gdprConsent: true,
        hasConsent: true,
        consentString: expect.stringContaining('gdpr_consent_'),
      })
    );
  });

  it('updates CCPA consent correctly', async () => {
    const { result } = renderHook(() => useAdConsent());

    await act(async () => {
      await result.current.updateCCPAConsent(false);
    });

    expect(mockStoreActions.updateConsentStatus).toHaveBeenCalledWith(
      expect.objectContaining({
        ccpaConsent: false,
        hasConsent: false,
      })
    );
  });

  it('saves consent to AsyncStorage', async () => {
    const { result } = renderHook(() => useAdConsent());

    await act(async () => {
      await result.current.updateGDPRConsent(true);
    });

    expect(mockAsyncStorage.setItem).toHaveBeenCalledWith(
      '@dreamjournal/ads-consent',
      expect.stringContaining('"gdprConsent":true')
    );
  });

  it('handles ATT permission request on iOS', async () => {
    // Mock Platform.OS
    jest.doMock('react-native/Libraries/Utilities/Platform', () => ({
      OS: 'ios',
    }));

    const { requestTrackingPermissionsAsync, getTrackingPermissionsAsync } = require('expo-tracking-transparency');
    
    getTrackingPermissionsAsync.mockResolvedValue({ status: 'undetermined' });
    requestTrackingPermissionsAsync.mockResolvedValue({ status: 'granted' });

    const { result } = renderHook(() => useAdConsent());

    await act(async () => {
      await result.current.requestATTPermission();
    });

    expect(requestTrackingPermissionsAsync).toHaveBeenCalled();
    expect(mockStoreActions.updateConsentStatus).toHaveBeenCalledWith(
      expect.objectContaining({
        attStatus: 'granted',
        hasConsent: true,
      })
    );
  });

  it('shows ATT pre-screen only once', async () => {
    mockAsyncStorage.getItem.mockResolvedValue(null); // No previous pre-screen shown

    const { result } = renderHook(() => useAdConsent());

    await act(async () => {
      await result.current.showATTPreScreen();
    });

    expect(mockStoreActions.setAttPromptShown).toHaveBeenCalledWith(true);
    expect(mockAsyncStorage.setItem).toHaveBeenCalledWith(
      '@dreamjournal/att-pre-screen-shown',
      'true'
    );
  });

  it('does not show ATT pre-screen if already shown', async () => {
    mockUseAdsStore.mockReturnValue({
      ...mockUseAdsStore(),
      attPromptShown: true,
    } as any);

    const { result } = renderHook(() => useAdConsent());

    const alertSpy = jest.spyOn(require('react-native'), 'Alert');

    await act(async () => {
      await result.current.showATTPreScreen();
    });

    expect(alertSpy.alert).not.toHaveBeenCalled();
  });

  it('checks consent requirement based on age and region', async () => {
    mockConsentUtils.isGDPRRegion.mockReturnValue(true);
    
    const { result } = renderHook(() => useAdConsent());

    // Mock outdated consent (older than 30 days)
    const oldTimestamp = Date.now() - (31 * 24 * 60 * 60 * 1000);
    mockUseAdsStore.mockReturnValue({
      consentStatus: {
        ...mockInitialConsentStatus,
        hasConsent: true,
        lastUpdated: oldTimestamp,
      },
      isConsentDialogVisible: false,
      attPromptShown: false,
      ...mockStoreActions,
    } as any);

    await act(async () => {
      await result.current.checkConsentRequirement();
    });

    expect(mockStoreActions.setConsentDialogVisible).toHaveBeenCalledWith(true);
  });

  it('handles consent storage errors gracefully', async () => {
    const consoleError = jest.spyOn(console, 'error').mockImplementation(() => {});
    mockAsyncStorage.setItem.mockRejectedValue(new Error('Storage error'));

    const { result } = renderHook(() => useAdConsent());

    await act(async () => {
      await result.current.updateGDPRConsent(true);
    });

    expect(consoleError).toHaveBeenCalledWith('Failed to save consent to storage:', expect.any(Error));
    
    consoleError.mockRestore();
  });

  it('handles consent loading errors gracefully', async () => {
    const consoleError = jest.spyOn(console, 'error').mockImplementation(() => {});
    mockAsyncStorage.getItem.mockRejectedValue(new Error('Storage error'));

    renderHook(() => useAdConsent());

    // Wait for async operations
    await act(async () => {
      await new Promise(resolve => setTimeout(resolve, 0));
    });

    expect(consoleError).toHaveBeenCalledWith('Failed to load consent from storage:', expect.any(Error));
    
    consoleError.mockRestore();
  });

  it('resets all consent data correctly', async () => {
    const { result } = renderHook(() => useAdConsent());

    await act(async () => {
      await result.current.resetConsent();
    });

    expect(mockAsyncStorage.removeItem).toHaveBeenCalledWith('@dreamjournal/ads-consent');
    expect(mockAsyncStorage.removeItem).toHaveBeenCalledWith('@dreamjournal/att-pre-screen-shown');
    expect(mockStoreActions.updateConsentStatus).toHaveBeenCalledWith(
      expect.objectContaining({
        hasConsent: false,
        gdprConsent: null,
        ccpaConsent: null,
        attStatus: null,
      })
    );
    expect(mockStoreActions.setAttPromptShown).toHaveBeenCalledWith(false);
  });
});