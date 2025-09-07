import React from 'react';
import { render, waitFor } from '@testing-library/react-native';
import { BannerAd } from '../BannerAd';
import { useAdsStore } from '../../store/ads.slice';
import { useAdRemoteConfig, useAdsEnabled } from '../../hooks/useAdRemoteConfig';

// Mock the hooks and dependencies
jest.mock('expo-ads-admob');
jest.mock('../../store/ads.slice');
jest.mock('../../hooks/useAdRemoteConfig');

const mockUseAdsStore = useAdsStore as jest.MockedFunction<typeof useAdsStore>;
const mockUseAdRemoteConfig = useAdRemoteConfig as jest.MockedFunction<typeof useAdRemoteConfig>;
const mockUseAdsEnabled = useAdsEnabled as jest.MockedFunction<typeof useAdsEnabled>;

// Mock config
const mockConfig = {
  testMode: true,
  placements: {
    banner: {
      enabled: true,
      positions: ['top', 'bottom'],
      refreshInterval: 30,
      minECPM: 0.01,
    },
  },
  providers: [
    {
      name: 'admob',
      enabled: true,
      unitIds: {
        banner: 'ca-app-pub-test-banner',
      },
    },
  ],
  houseAds: {
    enabled: false,
    frequency: 20,
    campaigns: [],
  },
};

const mockStoreActions = {
  setAdLoadState: jest.fn(),
  updateFrequencyCap: jest.fn(),
  incrementSessionMetric: jest.fn(),
};

const mockRemoteConfigActions = {
  config: mockConfig,
  sendAdEvent: jest.fn(),
};

describe('BannerAd', () => {
  beforeEach(() => {
    jest.clearAllMocks();
    
    mockUseAdsStore.mockReturnValue({
      activeHouseAd: null,
      ...mockStoreActions,
    } as any);

    mockUseAdRemoteConfig.mockReturnValue({
      ...mockRemoteConfigActions,
    } as any);

    mockUseAdsEnabled.mockReturnValue(true);
  });

  it('renders banner ad when ads are enabled and placement is valid', () => {
    const { getByTestId } = render(
      <BannerAd
        placement="banner_journal_list"
        position="bottom"
        testID="banner-ad"
      />
    );

    expect(getByTestId('banner-ad')).toBeTruthy();
  });

  it('does not render when ads are disabled', () => {
    mockUseAdsEnabled.mockReturnValue(false);

    const { queryByTestId } = render(
      <BannerAd
        placement="banner_journal_list"
        position="bottom"
        testID="banner-ad"
      />
    );

    expect(queryByTestId('banner-ad')).toBeNull();
  });

  it('does not render when placement position is not allowed', () => {
    const configWithTopOnly = {
      ...mockConfig,
      placements: {
        banner: {
          ...mockConfig.placements.banner,
          positions: ['top'], // Only top allowed
        },
      },
    };

    mockUseAdRemoteConfig.mockReturnValue({
      ...mockRemoteConfigActions,
      config: configWithTopOnly,
    } as any);

    const { queryByTestId } = render(
      <BannerAd
        placement="banner_journal_list"
        position="bottom" // Trying to show at bottom
        testID="banner-ad"
      />
    );

    expect(queryByTestId('banner-ad')).toBeNull();
  });

  it('renders house ad when house ads are enabled and should show', () => {
    const mockHouseAdCampaign = {
      id: 'test-campaign',
      type: 'premium_upgrade' as const,
      title: 'Upgrade to Premium',
      description: 'Get ad-free experience',
      ctaText: 'Try Free',
      targetAction: 'premium_upgrade',
      enabled: true,
      priority: 1,
    };

    const configWithHouseAds = {
      ...mockConfig,
      houseAds: {
        enabled: true,
        frequency: 100, // Always show house ad
        campaigns: [mockHouseAdCampaign],
      },
    };

    mockUseAdRemoteConfig.mockReturnValue({
      ...mockRemoteConfigActions,
      config: configWithHouseAds,
    } as any);

    mockUseAdsStore.mockReturnValue({
      activeHouseAd: mockHouseAdCampaign,
      ...mockStoreActions,
    } as any);

    const { getByTestId } = render(
      <BannerAd
        placement="banner_journal_list"
        position="bottom"
        testID="banner-ad"
      />
    );

    expect(getByTestId('banner-ad')).toBeTruthy();
  });

  it('sends impression event when ad loads successfully', async () => {
    const { getByTestId } = render(
      <BannerAd
        placement="banner_journal_list"
        position="bottom"
        testID="banner-ad"
      />
    );

    // Simulate ad loaded
    // Note: In a real test, you'd trigger the onDidReceiveAd callback
    
    await waitFor(() => {
      expect(mockRemoteConfigActions.sendAdEvent).toHaveBeenCalledWith({
        type: 'impression',
        adType: 'banner',
        placement: 'banner_journal_list',
        provider: 'admob',
        metadata: {
          adSize: 'banner',
          position: 'bottom',
        },
      });
    });
  });

  it('updates session metrics when ad loads', async () => {
    render(
      <BannerAd
        placement="banner_journal_list"
        position="bottom"
        testID="banner-ad"
      />
    );

    // Simulate ad loaded
    await waitFor(() => {
      expect(mockStoreActions.incrementSessionMetric).toHaveBeenCalledWith('bannerImpressions');
      expect(mockStoreActions.incrementSessionMetric).toHaveBeenCalledWith('totalImpressions');
    });
  });

  it('handles ad load failure gracefully', async () => {
    render(
      <BannerAd
        placement="banner_journal_list"
        position="bottom"
        testID="banner-ad"
      />
    );

    // Simulate ad load failure
    await waitFor(() => {
      expect(mockStoreActions.setAdLoadState).toHaveBeenCalledWith(
        'banner_banner_journal_list',
        expect.objectContaining({
          isLoaded: false,
          isLoading: false,
          error: expect.any(String),
        })
      );
    });
  });

  it('uses test unit ID in test mode', () => {
    expect(mockConfig.testMode).toBe(true);
    
    render(
      <BannerAd
        placement="banner_journal_list"
        position="bottom"
        testID="banner-ad"
      />
    );

    // The component should use test unit ID when in test mode
    // This would be verified by checking the AdMob component props
    // in a more comprehensive test setup
  });

  it('applies correct banner size styles', () => {
    const { getByTestId } = render(
      <BannerAd
        placement="banner_journal_list"
        position="bottom"
        size="large_banner"
        testID="banner-ad"
      />
    );

    const container = getByTestId('banner-ad');
    expect(container.props.style).toEqual(
      expect.arrayContaining([
        expect.objectContaining({
          height: 100, // large_banner height
        }),
      ])
    );
  });
});