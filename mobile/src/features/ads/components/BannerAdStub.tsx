import React from 'react';
import { View, Text, StyleSheet, Dimensions } from 'react-native';

import { Colors, Typography, Spacing, BorderRadius } from '@/styles';
import { useTheme } from '@/hooks/useTheme';
import { useAdConfig } from '../hooks/useAdConfig';

interface BannerAdStubProps {
  position?: 'top' | 'bottom';
  testID?: string;
}

export function BannerAdStub({ position = 'bottom', testID }: BannerAdStubProps) {
  const { colors } = useTheme();
  const { config, isEnabled } = useAdConfig();

  // Check if banner ads are enabled and this position is allowed
  const shouldShow = 
    isEnabled && 
    config?.placements.banner.enabled && 
    config?.placements.banner.positions.includes(position);

  if (!shouldShow) {
    return null;
  }

  return (
    <View 
      style={[
        styles.container,
        { 
          backgroundColor: colors.backgroundSecondary,
          borderColor: colors.border,
        }
      ]}
      testID={testID}
      accessibilityLabel="Reklam alanı"
      accessibilityRole="banner"
    >
      <Text style={[styles.label, { color: colors.textTertiary }]}>
        📢 Reklam
      </Text>
      <Text style={[styles.description, { color: colors.textSecondary }]}>
        Banner reklam burada görünecek
      </Text>
      <Text style={[styles.note, { color: colors.textTertiary }]}>
        (Geliştirme ortamında test görünümü)
      </Text>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    width: '100%',
    height: 60,
    justifyContent: 'center',
    alignItems: 'center',
    borderWidth: 1,
    borderStyle: 'dashed',
    borderRadius: BorderRadius.sm,
    margin: Spacing.sm,
  },
  label: {
    ...Typography.caption,
    fontWeight: '600',
    marginBottom: 2,
  },
  description: {
    ...Typography.caption,
    textAlign: 'center',
  },
  note: {
    ...Typography.caption,
    fontSize: 10,
    marginTop: 2,
  },
});