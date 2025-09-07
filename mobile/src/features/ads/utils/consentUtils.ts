import * as Localization from 'expo-localization';

const GDPR_REGIONS = [
  'AT', 'BE', 'BG', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE',
  'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL',
  'PT', 'RO', 'SK', 'SI', 'ES', 'SE', 'HR', 'GB', 'NO', 'IS',
  'LI', 'CH'
];

const CCPA_REGIONS = ['US-CA']; // California

export const getDeviceRegion = async (): Promise<string> => {
  try {
    const locale = Localization.locale;
    const region = Localization.region;
    
    // Return region code if available, otherwise extract from locale
    if (region) {
      return region;
    }
    
    if (locale.includes('-')) {
      return locale.split('-')[1];
    }
    
    return locale.toUpperCase();
  } catch (error) {
    console.warn('Failed to get device region:', error);
    return 'US'; // Default fallback
  }
};

export const isGDPRRegion = (region: string): boolean => {
  return GDPR_REGIONS.includes(region.toUpperCase());
};

export const isCCPARegion = (region: string): boolean => {
  // For CCPA, we need to check if it's California specifically
  return region === 'CA' || CCPA_REGIONS.includes(`US-${region}`);
};

export const getCMPRequirement = (region: string) => {
  const isGDPR = isGDPRRegion(region);
  const isCCPA = isCCPARegion(region);
  
  return {
    gdprRequired: isGDPR,
    ccpaRequired: isCCPA,
    cmpRequired: isGDPR || isCCPA,
    region,
  };
};

export const generateConsentString = (
  gdprConsent: boolean | null,
  ccpaConsent: boolean | null,
  purposes: number[] = []
): string => {
  // This is a simplified consent string. In production, you'd use
  // a proper IAB TCF (Transparency & Consent Framework) library
  const timestamp = Math.floor(Date.now() / 1000);
  const gdprFlag = gdprConsent === true ? '1' : gdprConsent === false ? '0' : '';
  const ccpaFlag = ccpaConsent === true ? '1' : ccpaConsent === false ? '0' : '';
  const purposesString = purposes.join(',');
  
  return `v1_${timestamp}_gdpr${gdprFlag}_ccpa${ccpaFlag}_purposes${purposesString}`;
};

export const parseConsentString = (consentString: string) => {
  try {
    const parts = consentString.split('_');
    if (parts.length < 4) return null;
    
    const timestamp = parseInt(parts[1]);
    const gdprPart = parts[2];
    const ccpaPart = parts[3];
    
    const gdprConsent = gdprPart === 'gdpr1' ? true : gdprPart === 'gdpr0' ? false : null;
    const ccpaConsent = ccpaPart === 'ccpa1' ? true : ccpaPart === 'ccpa0' ? false : null;
    
    return {
      timestamp,
      gdprConsent,
      ccpaConsent,
    };
  } catch (error) {
    console.warn('Failed to parse consent string:', error);
    return null;
  }
};

export const shouldShowConsentDialog = (
  lastConsentDate: number,
  currentRegion: string,
  consentVersion: string,
  currentVersion: string
): boolean => {
  const now = Date.now();
  const thirtyDaysMs = 30 * 24 * 60 * 60 * 1000;
  
  // Show if consent version is outdated
  if (consentVersion !== currentVersion) {
    return true;
  }
  
  // Show if in regulated region and no recent consent
  const cmpRequirement = getCMPRequirement(currentRegion);
  if (cmpRequirement.cmpRequired && (now - lastConsentDate) > thirtyDaysMs) {
    return true;
  }
  
  // Show if never consented and in regulated region
  if (cmpRequirement.cmpRequired && lastConsentDate === 0) {
    return true;
  }
  
  return false;
};