import React, { useState, useCallback } from 'react';
import {
  Modal,
  View,
  Text,
  TouchableOpacity,
  ScrollView,
  StyleSheet,
  SafeAreaView,
  Switch,
  Linking,
  Platform,
} from 'react-native';
import { useAdConsent } from '../hooks/useAdConsent';
import { getCMPRequirement } from '../utils/consentUtils';

interface ConsentDialogProps {
  visible: boolean;
  onClose: () => void;
  deviceRegion?: string;
}

export const ConsentDialog: React.FC<ConsentDialogProps> = ({
  visible,
  onClose,
  deviceRegion = 'US',
}) => {
  const {
    consentStatus,
    updateGDPRConsent,
    updateCCPAConsent,
    requestATTPermission,
    showATTPreScreen,
  } = useAdConsent();

  const [gdprConsent, setGdprConsent] = useState(consentStatus.gdprConsent ?? false);
  const [ccpaConsent, setCcpaConsent] = useState(consentStatus.ccpaConsent ?? false);
  const [isProcessing, setIsProcessing] = useState(false);

  const cmpRequirement = getCMPRequirement(deviceRegion);

  const handleAcceptAll = useCallback(async () => {
    setIsProcessing(true);
    try {
      if (cmpRequirement.gdprRequired) {
        await updateGDPRConsent(true);
      }
      if (cmpRequirement.ccpaRequired) {
        await updateCCPAConsent(true);
      }
      
      // Show ATT pre-screen for iOS
      if (Platform.OS === 'ios') {
        await showATTPreScreen();
      }
      
      onClose();
    } catch (error) {
      console.error('Failed to update consent:', error);
    } finally {
      setIsProcessing(false);
    }
  }, [cmpRequirement, updateGDPRConsent, updateCCPAConsent, showATTPreScreen, onClose]);

  const handleRejectAll = useCallback(async () => {
    setIsProcessing(true);
    try {
      if (cmpRequirement.gdprRequired) {
        await updateGDPRConsent(false);
      }
      if (cmpRequirement.ccpaRequired) {
        await updateCCPAConsent(false);
      }
      onClose();
    } catch (error) {
      console.error('Failed to update consent:', error);
    } finally {
      setIsProcessing(false);
    }
  }, [cmpRequirement, updateGDPRConsent, updateCCPAConsent, onClose]);

  const handleSavePreferences = useCallback(async () => {
    setIsProcessing(true);
    try {
      if (cmpRequirement.gdprRequired) {
        await updateGDPRConsent(gdprConsent);
      }
      if (cmpRequirement.ccpaRequired) {
        await updateCCPAConsent(ccpaConsent);
      }
      
      // Show ATT pre-screen if consented to tracking
      if (Platform.OS === 'ios' && (gdprConsent || ccpaConsent)) {
        await showATTPreScreen();
      }
      
      onClose();
    } catch (error) {
      console.error('Failed to save consent preferences:', error);
    } finally {
      setIsProcessing(false);
    }
  }, [gdprConsent, ccpaConsent, cmpRequirement, updateGDPRConsent, updateCCPAConsent, showATTPreScreen, onClose]);

  const openPrivacyPolicy = useCallback(() => {
    Linking.openURL('https://dreamjournal.app/privacy');
  }, []);

  const openTermsOfService = useCallback(() => {
    Linking.openURL('https://dreamjournal.app/terms');
  }, []);

  return (
    <Modal
      visible={visible}
      animationType="slide"
      presentationStyle="pageSheet"
      onRequestClose={onClose}
    >
      <SafeAreaView style={styles.container}>
        <View style={styles.header}>
          <Text style={styles.title}>Gizlilik Tercihleri</Text>
          <Text style={styles.subtitle}>
            Verilerinizin nasıl kullanıldığını kontrol edin
          </Text>
        </View>

        <ScrollView style={styles.content} showsVerticalScrollIndicator={false}>
          <View style={styles.section}>
            <Text style={styles.sectionTitle}>Reklam Kişiselleştirmesi</Text>
            <Text style={styles.sectionDescription}>
              Size daha ilgili reklamlar gösterebilmek için verilerinizi kullanmamıza izin verin. 
              Bu veriler yalnızca reklam deneyiminizi iyileştirmek için kullanılır.
            </Text>
          </View>

          {cmpRequirement.gdprRequired && (
            <View style={styles.consentItem}>
              <View style={styles.consentTextContainer}>
                <Text style={styles.consentTitle}>GDPR Onayı</Text>
                <Text style={styles.consentDescription}>
                  Kişisel verilerinizin işlenmesine ve reklamlar için kullanılmasına izin verin.
                </Text>
              </View>
              <Switch
                value={gdprConsent}
                onValueChange={setGdprConsent}
                trackColor={{ false: '#767577', true: '#6366f1' }}
                thumbColor={gdprConsent ? '#fff' : '#f4f3f4'}
                disabled={isProcessing}
              />
            </View>
          )}

          {cmpRequirement.ccpaRequired && (
            <View style={styles.consentItem}>
              <View style={styles.consentTextContainer}>
                <Text style={styles.consentTitle}>CCPA Onayı</Text>
                <Text style={styles.consentDescription}>
                  Kişisel bilgilerinizin satılmasına izin verin (California gizlilik yasası).
                </Text>
              </View>
              <Switch
                value={ccpaConsent}
                onValueChange={setCcpaConsent}
                trackColor={{ false: '#767577', true: '#6366f1' }}
                thumbColor={ccpaConsent ? '#fff' : '#f4f3f4'}
                disabled={isProcessing}
              />
            </View>
          )}

          <View style={styles.infoSection}>
            <Text style={styles.infoTitle}>Neden Bu Önemli?</Text>
            <Text style={styles.infoText}>
              • Kişiselleştirilmiş reklamlar size daha alakalı içerik sunar{'\n'}
              • Verileriniz asla üçüncü şahıslarla paylaşılmaz{'\n'}
              • İstediğiniz zaman tercihlerinizi değiştirebilirsiniz{'\n'}
              • Premium abonelikle tamamen reklamsız deneyim yaşayabilirsiniz
            </Text>
          </View>

          <View style={styles.linksSection}>
            <TouchableOpacity style={styles.link} onPress={openPrivacyPolicy}>
              <Text style={styles.linkText}>Gizlilik Politikası</Text>
            </TouchableOpacity>
            <TouchableOpacity style={styles.link} onPress={openTermsOfService}>
              <Text style={styles.linkText}>Kullanım Şartları</Text>
            </TouchableOpacity>
          </View>
        </ScrollView>

        <View style={styles.footer}>
          <TouchableOpacity
            style={[styles.button, styles.rejectButton]}
            onPress={handleRejectAll}
            disabled={isProcessing}
          >
            <Text style={styles.rejectButtonText}>
              {isProcessing ? 'İşleniyor...' : 'Reddet'}
            </Text>
          </TouchableOpacity>

          <TouchableOpacity
            style={[styles.button, styles.saveButton]}
            onPress={handleSavePreferences}
            disabled={isProcessing}
          >
            <Text style={styles.saveButtonText}>
              {isProcessing ? 'Kaydediliyor...' : 'Tercihleri Kaydet'}
            </Text>
          </TouchableOpacity>

          <TouchableOpacity
            style={[styles.button, styles.acceptButton]}
            onPress={handleAcceptAll}
            disabled={isProcessing}
          >
            <Text style={styles.acceptButtonText}>
              {isProcessing ? 'İşleniyor...' : 'Tümünü Kabul Et'}
            </Text>
          </TouchableOpacity>
        </View>
      </SafeAreaView>
    </Modal>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#fff',
  },
  header: {
    padding: 20,
    paddingBottom: 10,
    borderBottomWidth: 1,
    borderBottomColor: '#e5e5e5',
  },
  title: {
    fontSize: 24,
    fontWeight: '700',
    color: '#1a1a1a',
    marginBottom: 8,
  },
  subtitle: {
    fontSize: 16,
    color: '#666',
    lineHeight: 20,
  },
  content: {
    flex: 1,
    paddingHorizontal: 20,
  },
  section: {
    paddingVertical: 20,
  },
  sectionTitle: {
    fontSize: 18,
    fontWeight: '600',
    color: '#1a1a1a',
    marginBottom: 8,
  },
  sectionDescription: {
    fontSize: 14,
    color: '#666',
    lineHeight: 20,
  },
  consentItem: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    paddingVertical: 16,
    borderTopWidth: 1,
    borderTopColor: '#e5e5e5',
  },
  consentTextContainer: {
    flex: 1,
    marginRight: 16,
  },
  consentTitle: {
    fontSize: 16,
    fontWeight: '600',
    color: '#1a1a1a',
    marginBottom: 4,
  },
  consentDescription: {
    fontSize: 14,
    color: '#666',
    lineHeight: 18,
  },
  infoSection: {
    backgroundColor: '#f8fafc',
    padding: 16,
    borderRadius: 8,
    marginVertical: 20,
  },
  infoTitle: {
    fontSize: 16,
    fontWeight: '600',
    color: '#1a1a1a',
    marginBottom: 8,
  },
  infoText: {
    fontSize: 14,
    color: '#4b5563',
    lineHeight: 20,
  },
  linksSection: {
    flexDirection: 'row',
    justifyContent: 'space-around',
    paddingVertical: 20,
    borderTopWidth: 1,
    borderTopColor: '#e5e5e5',
  },
  link: {
    padding: 8,
  },
  linkText: {
    fontSize: 14,
    color: '#6366f1',
    fontWeight: '600',
    textDecorationLine: 'underline',
  },
  footer: {
    padding: 20,
    paddingTop: 16,
    borderTopWidth: 1,
    borderTopColor: '#e5e5e5',
  },
  button: {
    paddingVertical: 14,
    paddingHorizontal: 16,
    borderRadius: 8,
    marginBottom: 12,
    alignItems: 'center',
  },
  rejectButton: {
    backgroundColor: '#f3f4f6',
    borderWidth: 1,
    borderColor: '#d1d5db',
  },
  rejectButtonText: {
    fontSize: 16,
    fontWeight: '600',
    color: '#374151',
  },
  saveButton: {
    backgroundColor: '#e5e7eb',
    borderWidth: 1,
    borderColor: '#d1d5db',
  },
  saveButtonText: {
    fontSize: 16,
    fontWeight: '600',
    color: '#374151',
  },
  acceptButton: {
    backgroundColor: '#6366f1',
  },
  acceptButtonText: {
    fontSize: 16,
    fontWeight: '600',
    color: '#fff',
  },
});

export default ConsentDialog;