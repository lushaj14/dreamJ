import React, { useState, useCallback } from 'react';
import {
  View,
  Text,
  ScrollView,
  TouchableOpacity,
  StyleSheet,
  Alert,
  SafeAreaView,
  Switch,
} from 'react-native';
import { useAdsStore } from '../store/ads.slice';
import { useAdRemoteConfig, useAdsEnabled } from '../hooks/useAdRemoteConfig';
import { useAdConsent } from '../hooks/useAdConsent';
import { 
  useInterstitialAd, 
  useRewardedAd, 
  BannerAd, 
  NativeAd, 
  ConsentDialog 
} from '../components';
import { AdPlacement } from '../model/types';

export const AdDemoScreen: React.FC = () => {
  const [showConsentDialog, setShowConsentDialog] = useState(false);
  const [testMode, setTestMode] = useState(true);
  
  const { config, refetchConfig, syncPendingEvents } = useAdRemoteConfig();
  const adsEnabled = useAdsEnabled();
  const {
    consentStatus,
    isConsentRequired,
    showConsentDialog: showConsentModal,
    resetConsent,
  } = useAdConsent();
  
  const {
    sessionMetrics,
    frequencyCapState,
    pendingEvents,
    isPremium,
    setPremiumStatus,
    resetSession,
    resetDailyLimits,
  } = useAdsStore();

  // Initialize ad components
  const {
    showAd: showInterstitial,
    isReady: interstitialReady,
    isShowing: interstitialShowing,
    InterstitialGateComponent: InterstitialGate,
  } = useInterstitialAd('interstitial_analysis_exit', 'demo_trigger');

  const {
    showAd: showRewardedAd,
    isReady: rewardedReady,
    isShowing: rewardedShowing,
    rewardConfig,
    RewardedGateComponent: RewardedGate,
  } = useRewardedAd('rewarded_premium_preview', 'premium_preview');

  const handleShowInterstitial = useCallback(async () => {
    const success = await showInterstitial();
    if (!success) {
      Alert.alert('Interstitial Ad', 'Failed to show interstitial ad or not ready yet');
    }
  }, [showInterstitial]);

  const handleShowRewarded = useCallback(async () => {
    const success = await showRewardedAd();
    if (!success) {
      Alert.alert('Rewarded Ad', 'Failed to show rewarded ad or not ready yet');
    }
  }, [showRewardedAd]);

  const handleRefetchConfig = useCallback(() => {
    refetchConfig();
  }, [refetchConfig]);

  const handleSyncEvents = useCallback(() => {
    syncPendingEvents();
  }, [syncPendingEvents]);

  const handleResetConsent = useCallback(() => {
    Alert.alert(
      'Reset Consent',
      'Are you sure you want to reset all consent data?',
      [
        { text: 'Cancel', style: 'cancel' },
        { text: 'Reset', style: 'destructive', onPress: resetConsent },
      ]
    );
  }, [resetConsent]);

  const handleRewardEarned = useCallback((reward) => {
    Alert.alert(
      'Reward Earned!',
      `You earned: ${reward.description}\nValue: ${reward.value}`,
      [{ text: 'OK' }]
    );
  }, []);

  return (
    <SafeAreaView style={styles.container}>
      <ScrollView style={styles.content} showsVerticalScrollIndicator={false}>
        {/* Header */}
        <View style={styles.header}>
          <Text style={styles.title}>Ads Demo & Testing</Text>
          <Text style={styles.subtitle}>Test ad components and configuration</Text>
        </View>

        {/* Configuration Status */}
        <View style={styles.section}>
          <Text style={styles.sectionTitle}>Configuration Status</Text>
          <View style={styles.statusGrid}>
            <View style={styles.statusItem}>
              <Text style={styles.statusLabel}>Ads Enabled</Text>
              <Text style={[styles.statusValue, adsEnabled ? styles.statusGood : styles.statusBad]}>
                {adsEnabled ? 'Yes' : 'No'}
              </Text>
            </View>
            <View style={styles.statusItem}>
              <Text style={styles.statusLabel}>Config Loaded</Text>
              <Text style={[styles.statusValue, config ? styles.statusGood : styles.statusBad]}>
                {config ? 'Yes' : 'No'}
              </Text>
            </View>
            <View style={styles.statusItem}>
              <Text style={styles.statusLabel}>Has Consent</Text>
              <Text style={[styles.statusValue, consentStatus.hasConsent ? styles.statusGood : styles.statusBad]}>
                {consentStatus.hasConsent ? 'Yes' : 'No'}
              </Text>
            </View>
            <View style={styles.statusItem}>
              <Text style={styles.statusLabel}>Premium User</Text>
              <Text style={[styles.statusValue, isPremium ? styles.statusGood : styles.statusNeutral]}>
                {isPremium ? 'Yes' : 'No'}
              </Text>
            </View>
          </View>
        </View>

        {/* Session Metrics */}
        <View style={styles.section}>
          <Text style={styles.sectionTitle}>Session Metrics</Text>
          <View style={styles.metricsGrid}>
            <View style={styles.metricItem}>
              <Text style={styles.metricValue}>{sessionMetrics.totalImpressions}</Text>
              <Text style={styles.metricLabel}>Total Impressions</Text>
            </View>
            <View style={styles.metricItem}>
              <Text style={styles.metricValue}>{sessionMetrics.bannerImpressions}</Text>
              <Text style={styles.metricLabel}>Banner</Text>
            </View>
            <View style={styles.metricItem}>
              <Text style={styles.metricValue}>{sessionMetrics.nativeImpressions}</Text>
              <Text style={styles.metricLabel}>Native</Text>
            </View>
            <View style={styles.metricItem}>
              <Text style={styles.metricValue}>{sessionMetrics.interstitialShown}</Text>
              <Text style={styles.metricLabel}>Interstitial</Text>
            </View>
            <View style={styles.metricItem}>
              <Text style={styles.metricValue}>{sessionMetrics.rewardsEarned}</Text>
              <Text style={styles.metricLabel}>Rewards</Text>
            </View>
            <View style={styles.metricItem}>
              <Text style={styles.metricValue}>{pendingEvents.length}</Text>
              <Text style={styles.metricLabel}>Pending Events</Text>
            </View>
          </View>
        </View>

        {/* Ad Component Tests */}
        <View style={styles.section}>
          <Text style={styles.sectionTitle}>Banner Ad Test</Text>
          <BannerAd
            placement="banner_journal_list"
            position="bottom"
            style={styles.bannerAdContainer}
            testID="demo-banner-ad"
          />
        </View>

        <View style={styles.section}>
          <Text style={styles.sectionTitle}>Native Ad Test</Text>
          <NativeAd
            placement="native_journal_feed"
            index={4}
            style={styles.nativeAdContainer}
            testID="demo-native-ad"
          />
        </View>

        {/* Ad Controls */}
        <View style={styles.section}>
          <Text style={styles.sectionTitle}>Ad Controls</Text>
          
          <TouchableOpacity
            style={[styles.button, !interstitialReady && styles.buttonDisabled]}
            onPress={handleShowInterstitial}
            disabled={!interstitialReady || interstitialShowing}
          >
            <Text style={styles.buttonText}>
              Show Interstitial Ad {!interstitialReady ? '(Not Ready)' : ''}
            </Text>
          </TouchableOpacity>

          <TouchableOpacity
            style={[styles.button, styles.rewardedButton, !rewardedReady && styles.buttonDisabled]}
            onPress={handleShowRewarded}
            disabled={!rewardedReady || rewardedShowing}
          >
            <Text style={styles.buttonText}>
              Show Rewarded Ad {!rewardedReady ? '(Not Ready)' : ''}
            </Text>
          </TouchableOpacity>

          {rewardConfig && (
            <Text style={styles.rewardInfo}>
              Reward: {rewardConfig.description} (Value: {rewardConfig.value})
            </Text>
          )}
        </View>

        {/* Configuration Controls */}
        <View style={styles.section}>
          <Text style={styles.sectionTitle}>Configuration Controls</Text>
          
          <TouchableOpacity style={styles.button} onPress={handleRefetchConfig}>
            <Text style={styles.buttonText}>Refetch Remote Config</Text>
          </TouchableOpacity>

          <TouchableOpacity style={styles.button} onPress={handleSyncEvents}>
            <Text style={styles.buttonText}>Sync Pending Events</Text>
          </TouchableOpacity>

          <View style={styles.switchRow}>
            <Text style={styles.switchLabel}>Premium User (No Ads)</Text>
            <Switch
              value={isPremium}
              onValueChange={setPremiumStatus}
              trackColor={{ false: '#767577', true: '#6366f1' }}
              thumbColor={isPremium ? '#fff' : '#f4f3f4'}
            />
          </View>
        </View>

        {/* Consent Controls */}
        <View style={styles.section}>
          <Text style={styles.sectionTitle}>Consent Management</Text>
          
          <TouchableOpacity style={styles.button} onPress={showConsentModal}>
            <Text style={styles.buttonText}>Show Consent Dialog</Text>
          </TouchableOpacity>

          <TouchableOpacity style={[styles.button, styles.warningButton]} onPress={handleResetConsent}>
            <Text style={styles.buttonText}>Reset All Consent Data</Text>
          </TouchableOpacity>

          <Text style={styles.consentInfo}>
            GDPR: {consentStatus.gdprConsent?.toString() ?? 'null'} | 
            CCPA: {consentStatus.ccpaConsent?.toString() ?? 'null'} | 
            ATT: {consentStatus.attStatus ?? 'null'}
          </Text>
        </View>

        {/* Debug Controls */}
        <View style={styles.section}>
          <Text style={styles.sectionTitle}>Debug Controls</Text>
          
          <TouchableOpacity style={styles.button} onPress={resetSession}>
            <Text style={styles.buttonText}>Reset Session</Text>
          </TouchableOpacity>

          <TouchableOpacity style={styles.button} onPress={resetDailyLimits}>
            <Text style={styles.buttonText}>Reset Daily Limits</Text>
          </TouchableOpacity>
        </View>

        {/* Current Configuration Display */}
        {config && (
          <View style={styles.section}>
            <Text style={styles.sectionTitle}>Current Configuration</Text>
            <View style={styles.configContainer}>
              <Text style={styles.configText}>
                {JSON.stringify(config, null, 2)}
              </Text>
            </View>
          </View>
        )}
      </ScrollView>

      {/* Ad Gate Components */}
      <InterstitialGate
        onAdClosed={() => console.log('Interstitial closed')}
        onAdFailed={(error) => console.error('Interstitial failed:', error)}
      />

      <RewardedGate
        onAdClosed={() => console.log('Rewarded ad closed')}
        onAdFailed={(error) => console.error('Rewarded ad failed:', error)}
        onRewardEarned={handleRewardEarned}
      />

      {/* Consent Dialog */}
      <ConsentDialog
        visible={showConsentDialog}
        onClose={() => setShowConsentDialog(false)}
      />
    </SafeAreaView>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#f8fafc',
  },
  content: {
    flex: 1,
  },
  header: {
    padding: 20,
    backgroundColor: '#fff',
    borderBottomWidth: 1,
    borderBottomColor: '#e5e7eb',
  },
  title: {
    fontSize: 24,
    fontWeight: '700',
    color: '#1f2937',
    marginBottom: 4,
  },
  subtitle: {
    fontSize: 16,
    color: '#6b7280',
  },
  section: {
    backgroundColor: '#fff',
    marginTop: 12,
    padding: 20,
  },
  sectionTitle: {
    fontSize: 18,
    fontWeight: '600',
    color: '#1f2937',
    marginBottom: 16,
  },
  statusGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 12,
  },
  statusItem: {
    flex: 1,
    minWidth: '45%',
    padding: 12,
    backgroundColor: '#f3f4f6',
    borderRadius: 8,
  },
  statusLabel: {
    fontSize: 12,
    color: '#6b7280',
    marginBottom: 4,
  },
  statusValue: {
    fontSize: 16,
    fontWeight: '600',
  },
  statusGood: {
    color: '#10b981',
  },
  statusBad: {
    color: '#ef4444',
  },
  statusNeutral: {
    color: '#6b7280',
  },
  metricsGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 12,
  },
  metricItem: {
    flex: 1,
    minWidth: '30%',
    alignItems: 'center',
    padding: 12,
    backgroundColor: '#f8fafc',
    borderRadius: 8,
    borderWidth: 1,
    borderColor: '#e5e7eb',
  },
  metricValue: {
    fontSize: 20,
    fontWeight: '700',
    color: '#1f2937',
    marginBottom: 4,
  },
  metricLabel: {
    fontSize: 12,
    color: '#6b7280',
    textAlign: 'center',
  },
  bannerAdContainer: {
    marginVertical: 8,
  },
  nativeAdContainer: {
    marginVertical: 8,
  },
  button: {
    backgroundColor: '#6366f1',
    paddingVertical: 12,
    paddingHorizontal: 16,
    borderRadius: 8,
    marginBottom: 12,
    alignItems: 'center',
  },
  buttonDisabled: {
    backgroundColor: '#9ca3af',
  },
  rewardedButton: {
    backgroundColor: '#10b981',
  },
  warningButton: {
    backgroundColor: '#ef4444',
  },
  buttonText: {
    color: '#fff',
    fontSize: 16,
    fontWeight: '600',
  },
  rewardInfo: {
    fontSize: 14,
    color: '#6b7280',
    textAlign: 'center',
    marginBottom: 12,
  },
  switchRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingVertical: 8,
  },
  switchLabel: {
    fontSize: 16,
    color: '#1f2937',
  },
  consentInfo: {
    fontSize: 12,
    color: '#6b7280',
    marginTop: 8,
    textAlign: 'center',
  },
  configContainer: {
    backgroundColor: '#f8fafc',
    borderRadius: 8,
    padding: 12,
    borderWidth: 1,
    borderColor: '#e5e7eb',
  },
  configText: {
    fontSize: 12,
    color: '#374151',
    fontFamily: 'monospace',
  },
});

export default AdDemoScreen;