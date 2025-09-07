import React, { useState } from 'react';
import { View, Text, StyleSheet, Modal, TouchableOpacity } from 'react-native';
import { Ionicons } from '@expo/vector-icons';

import { Colors, Typography, Spacing, BorderRadius } from '@/styles';
import { useTheme } from '@/hooks/useTheme';
import { Button } from '@/components/Button';
import { useAdConfig } from '../hooks/useAdConfig';

interface InterstitialGateStubProps {
  visible: boolean;
  onClose: () => void;
  onContinue: () => void;
  placement: string;
  testID?: string;
}

export function InterstitialGateStub({ 
  visible, 
  onClose, 
  onContinue, 
  placement,
  testID 
}: InterstitialGateStubProps) {
  const { colors } = useTheme();
  const { config, isEnabled, trackAdEvent } = useAdConfig();
  const [countdown, setCountdown] = useState(5);

  const shouldShow = isEnabled && config?.placements.interstitial.enabled;

  React.useEffect(() => {
    if (visible && shouldShow) {
      trackAdEvent({
        type: 'impression',
        adType: 'interstitial',
        placement,
        timestamp: Date.now(),
      });

      const timer = setInterval(() => {
        setCountdown(prev => {
          if (prev <= 1) {
            clearInterval(timer);
            return 0;
          }
          return prev - 1;
        });
      }, 1000);

      return () => clearInterval(timer);
    }
  }, [visible, shouldShow, placement, trackAdEvent]);

  if (!shouldShow) {
    // If ads are disabled, skip the interstitial
    onContinue();
    return null;
  }

  const handleClose = () => {
    trackAdEvent({
      type: 'close',
      adType: 'interstitial',
      placement,
      timestamp: Date.now(),
    });
    onClose();
  };

  const handleContinue = () => {
    trackAdEvent({
      type: 'click',
      adType: 'interstitial',
      placement,
      timestamp: Date.now(),
    });
    onContinue();
  };

  return (
    <Modal
      visible={visible}
      animationType="fade"
      transparent={true}
      testID={testID}
    >
      <View style={styles.overlay}>
        <View style={[styles.container, { backgroundColor: colors.background }]}>
          {/* Close button */}
          <TouchableOpacity
            style={styles.closeButton}
            onPress={handleClose}
            disabled={countdown > 0}
            testID="interstitial-close"
          >
            <Ionicons 
              name="close" 
              size={24} 
              color={countdown > 0 ? colors.textTertiary : colors.text} 
            />
          </TouchableOpacity>

          {/* Ad content */}
          <View style={styles.content}>
            <View style={[styles.adSpace, { backgroundColor: colors.backgroundSecondary }]}>
              <Ionicons name="play-circle-outline" size={48} color={colors.textTertiary} />
              <Text style={[styles.adLabel, { color: colors.textTertiary }]}>
                📺 İnterstitial Reklam
              </Text>
              <Text style={[styles.adDescription, { color: colors.textSecondary }]}>
                Tam ekran reklam burada gösterilecek
              </Text>
              
              {countdown > 0 && (
                <View style={styles.countdown}>
                  <Text style={[styles.countdownText, { color: colors.text }]}>
                    {countdown}
                  </Text>
                  <Text style={[styles.countdownLabel, { color: colors.textSecondary }]}>
                    saniye sonra devam edebilirsiniz
                  </Text>
                </View>
              )}
            </View>

            {/* Continue button */}
            <Button
              title="Devam Et"
              onPress={handleContinue}
              variant="primary"
              disabled={countdown > 0}
              style={styles.continueButton}
              testID="interstitial-continue"
            />

            {/* Development info */}
            <Text style={[styles.devInfo, { color: colors.textTertiary }]}>
              Interstitial Ad Stub - {placement}
            </Text>
          </View>
        </View>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  overlay: {
    flex: 1,
    backgroundColor: 'rgba(0, 0, 0, 0.8)',
    justifyContent: 'center',
    alignItems: 'center',
    padding: Spacing.lg,
  },
  container: {
    width: '100%',
    maxWidth: 400,
    borderRadius: BorderRadius.lg,
    padding: Spacing.lg,
    position: 'relative',
  },
  closeButton: {
    position: 'absolute',
    top: Spacing.md,
    right: Spacing.md,
    zIndex: 1,
    padding: Spacing.sm,
  },
  content: {
    alignItems: 'center',
  },
  adSpace: {
    width: '100%',
    height: 250,
    borderRadius: BorderRadius.lg,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: Spacing.lg,
    borderWidth: 2,
    borderStyle: 'dashed',
    borderColor: Colors.light.border,
  },
  adLabel: {
    ...Typography.h4,
    marginTop: Spacing.md,
    marginBottom: Spacing.sm,
  },
  adDescription: {
    ...Typography.body,
    textAlign: 'center',
    marginBottom: Spacing.lg,
  },
  countdown: {
    alignItems: 'center',
  },
  countdownText: {
    ...Typography.h1,
    fontWeight: '700',
  },
  countdownLabel: {
    ...Typography.bodySmall,
    textAlign: 'center',
  },
  continueButton: {
    width: '100%',
    marginBottom: Spacing.md,
  },
  devInfo: {
    ...Typography.caption,
    fontSize: 10,
  },
});