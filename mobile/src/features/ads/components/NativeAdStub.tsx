import React from 'react';
import { View, Text, StyleSheet, TouchableOpacity } from 'react-native';
import { Ionicons } from '@expo/vector-icons';

import { Colors, Typography, Spacing, BorderRadius } from '@/styles';
import { useTheme } from '@/hooks/useTheme';
import { useAdConfig } from '../hooks/useAdConfig';

interface NativeAdStubProps {
  placement: string;
  testID?: string;
}

export function NativeAdStub({ placement, testID }: NativeAdStubProps) {
  const { colors } = useTheme();
  const { config, isEnabled, trackAdEvent } = useAdConfig();

  const shouldShow = isEnabled && config?.placements.native.enabled;

  if (!shouldShow) {
    return null;
  }

  const handlePress = () => {
    trackAdEvent({
      type: 'click',
      adType: 'native',
      placement,
      timestamp: Date.now(),
    });
  };

  return (
    <TouchableOpacity
      style={[
        styles.container,
        { 
          backgroundColor: colors.surface,
          borderColor: colors.border,
        }
      ]}
      onPress={handlePress}
      activeOpacity={0.8}
      testID={testID}
      accessibilityLabel="Native reklam"
      accessibilityHint="Reklamı açmak için dokun"
      accessibilityRole="button"
    >
      {/* Sponsored label */}
      <View style={styles.header}>
        <Text style={[styles.sponsored, { color: colors.textTertiary }]}>
          Sponsorlu
        </Text>
        <Ionicons name="information-circle-outline" size={14} color={colors.textTertiary} />
      </View>

      {/* Ad content */}
      <View style={styles.content}>
        <View style={[styles.adImage, { backgroundColor: colors.backgroundSecondary }]}>
          <Ionicons name="image-outline" size={24} color={colors.textTertiary} />
        </View>
        
        <View style={styles.adText}>
          <Text style={[styles.adTitle, { color: colors.text }]}>
            Reklam Başlığı
          </Text>
          <Text style={[styles.adDescription, { color: colors.textSecondary }]}>
            Bu alan gerçek native reklamlar için ayrılmış. İçerik organik görünümle entegre olacak.
          </Text>
          <Text style={[styles.callToAction, { color: colors.primary }]}>
            Daha Fazla Bilgi
          </Text>
        </View>
      </View>

      {/* Development note */}
      <Text style={[styles.devNote, { color: colors.textTertiary }]}>
        (Native ad placeholder - {placement})
      </Text>
    </TouchableOpacity>
  );
}

const styles = StyleSheet.create({
  container: {
    marginHorizontal: Spacing.lg,
    marginVertical: Spacing.md,
    padding: Spacing.md,
    borderRadius: BorderRadius.lg,
    borderWidth: 1,
    borderStyle: 'dashed',
  },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: Spacing.sm,
  },
  sponsored: {
    ...Typography.caption,
    fontWeight: '600',
    marginRight: Spacing.xs,
  },
  content: {
    flexDirection: 'row',
    marginBottom: Spacing.sm,
  },
  adImage: {
    width: 60,
    height: 60,
    borderRadius: BorderRadius.md,
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: Spacing.md,
  },
  adText: {
    flex: 1,
  },
  adTitle: {
    ...Typography.body,
    fontWeight: '600',
    marginBottom: Spacing.xs,
  },
  adDescription: {
    ...Typography.bodySmall,
    lineHeight: 18,
    marginBottom: Spacing.sm,
  },
  callToAction: {
    ...Typography.bodySmall,
    fontWeight: '600',
  },
  devNote: {
    ...Typography.caption,
    fontSize: 10,
    textAlign: 'center',
  },
});