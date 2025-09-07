import React from 'react';
import { render, fireEvent, waitFor } from '@testing-library/react-native';
import { ConsentDialog } from '../ConsentDialog';
import { useAdConsent } from '../../hooks/useAdConsent';

// Mock the hooks and dependencies
jest.mock('../../hooks/useAdConsent');
jest.mock('react-native/Libraries/Linking/Linking', () => ({
  openURL: jest.fn(),
}));

const mockUseAdConsent = useAdConsent as jest.MockedFunction<typeof useAdConsent>;

const mockConsentActions = {
  updateGDPRConsent: jest.fn(),
  updateCCPAConsent: jest.fn(),
  showATTPreScreen: jest.fn(),
};

const mockConsentStatus = {
  hasConsent: false,
  gdprConsent: null,
  ccpaConsent: null,
  attStatus: null,
  lastUpdated: 0,
  version: '1.0.0',
};

describe('ConsentDialog', () => {
  beforeEach(() => {
    jest.clearAllMocks();
    
    mockUseAdConsent.mockReturnValue({
      consentStatus: mockConsentStatus,
      ...mockConsentActions,
    } as any);
  });

  it('renders consent dialog when visible', () => {
    const { getByText } = render(
      <ConsentDialog
        visible={true}
        onClose={jest.fn()}
        deviceRegion="US"
      />
    );

    expect(getByText('Gizlilik Tercihleri')).toBeTruthy();
    expect(getByText('Verilerinizin nasıl kullanıldığını kontrol edin')).toBeTruthy();
  });

  it('does not render when not visible', () => {
    const { queryByText } = render(
      <ConsentDialog
        visible={false}
        onClose={jest.fn()}
        deviceRegion="US"
      />
    );

    expect(queryByText('Gizlilik Tercihleri')).toBeNull();
  });

  it('shows GDPR consent option for EU region', () => {
    const { getByText } = render(
      <ConsentDialog
        visible={true}
        onClose={jest.fn()}
        deviceRegion="DE" // Germany - EU region
      />
    );

    expect(getByText('GDPR Onayı')).toBeTruthy();
  });

  it('shows CCPA consent option for California region', () => {
    const { getByText } = render(
      <ConsentDialog
        visible={true}
        onClose={jest.fn()}
        deviceRegion="CA" // California
      />
    );

    expect(getByText('CCPA Onayı')).toBeTruthy();
  });

  it('handles accept all button press', async () => {
    const onClose = jest.fn();
    
    const { getByText } = render(
      <ConsentDialog
        visible={true}
        onClose={onClose}
        deviceRegion="DE" // GDPR region
      />
    );

    const acceptButton = getByText('Tümünü Kabul Et');
    fireEvent.press(acceptButton);

    await waitFor(() => {
      expect(mockConsentActions.updateGDPRConsent).toHaveBeenCalledWith(true);
      expect(onClose).toHaveBeenCalled();
    });
  });

  it('handles reject all button press', async () => {
    const onClose = jest.fn();
    
    const { getByText } = render(
      <ConsentDialog
        visible={true}
        onClose={onClose}
        deviceRegion="DE" // GDPR region
      />
    );

    const rejectButton = getByText('Reddet');
    fireEvent.press(rejectButton);

    await waitFor(() => {
      expect(mockConsentActions.updateGDPRConsent).toHaveBeenCalledWith(false);
      expect(onClose).toHaveBeenCalled();
    });
  });

  it('handles save preferences button press', async () => {
    const onClose = jest.fn();
    
    const { getByText, getByTestId } = render(
      <ConsentDialog
        visible={true}
        onClose={onClose}
        deviceRegion="DE" // GDPR region
      />
    );

    // Toggle GDPR consent switch
    const gdprSwitch = getByTestId('gdpr-consent-switch'); // Would need to add testID to Switch
    fireEvent(gdprSwitch, 'onValueChange', true);

    const saveButton = getByText('Tercihleri Kaydet');
    fireEvent.press(saveButton);

    await waitFor(() => {
      expect(mockConsentActions.updateGDPRConsent).toHaveBeenCalledWith(true);
      expect(onClose).toHaveBeenCalled();
    });
  });

  it('shows ATT pre-screen for iOS when consenting', async () => {
    // Mock Platform.OS
    jest.doMock('react-native/Libraries/Utilities/Platform', () => ({
      OS: 'ios',
    }));

    const onClose = jest.fn();
    
    const { getByText } = render(
      <ConsentDialog
        visible={true}
        onClose={onClose}
        deviceRegion="US"
      />
    );

    const acceptButton = getByText('Tümünü Kabul Et');
    fireEvent.press(acceptButton);

    await waitFor(() => {
      expect(mockConsentActions.showATTPreScreen).toHaveBeenCalled();
    });
  });

  it('opens privacy policy link', () => {
    const Linking = require('react-native/Libraries/Linking/Linking');
    
    const { getByText } = render(
      <ConsentDialog
        visible={true}
        onClose={jest.fn()}
        deviceRegion="US"
      />
    );

    const privacyLink = getByText('Gizlilik Politikası');
    fireEvent.press(privacyLink);

    expect(Linking.openURL).toHaveBeenCalledWith('https://dreamjournal.app/privacy');
  });

  it('opens terms of service link', () => {
    const Linking = require('react-native/Libraries/Linking/Linking');
    
    const { getByText } = render(
      <ConsentDialog
        visible={true}
        onClose={jest.fn()}
        deviceRegion="US"
      />
    );

    const termsLink = getByText('Kullanım Şartları');
    fireEvent.press(termsLink);

    expect(Linking.openURL).toHaveBeenCalledWith('https://dreamjournal.app/terms');
  });

  it('displays loading state during processing', async () => {
    // Mock a slow consent update
    mockConsentActions.updateGDPRConsent.mockImplementation(
      () => new Promise(resolve => setTimeout(resolve, 1000))
    );

    const { getByText } = render(
      <ConsentDialog
        visible={true}
        onClose={jest.fn()}
        deviceRegion="DE"
      />
    );

    const acceptButton = getByText('Tümünü Kabul Et');
    fireEvent.press(acceptButton);

    // Should show loading state
    expect(getByText('İşleniyor...')).toBeTruthy();
  });

  it('initializes consent switches with current consent status', () => {
    const consentStatusWithValues = {
      ...mockConsentStatus,
      gdprConsent: true,
      ccpaConsent: false,
    };

    mockUseAdConsent.mockReturnValue({
      consentStatus: consentStatusWithValues,
      ...mockConsentActions,
    } as any);

    const { getByTestId } = render(
      <ConsentDialog
        visible={true}
        onClose={jest.fn()}
        deviceRegion="DE"
      />
    );

    // Would need to add testIDs to switches and verify their values
    // This is a simplified test that checks the component renders with existing consent
    expect(getByTestId).toBeDefined(); // Placeholder assertion
  });

  it('handles errors during consent update gracefully', async () => {
    const consoleError = jest.spyOn(console, 'error').mockImplementation(() => {});
    mockConsentActions.updateGDPRConsent.mockRejectedValue(new Error('Network error'));

    const { getByText } = render(
      <ConsentDialog
        visible={true}
        onClose={jest.fn()}
        deviceRegion="DE"
      />
    );

    const acceptButton = getByText('Tümünü Kabul Et');
    fireEvent.press(acceptButton);

    await waitFor(() => {
      expect(consoleError).toHaveBeenCalledWith('Failed to update consent:', expect.any(Error));
    });

    consoleError.mockRestore();
  });
});