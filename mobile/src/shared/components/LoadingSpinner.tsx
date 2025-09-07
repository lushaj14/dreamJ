import React from 'react';
import { View, ActivityIndicator, Text, StyleSheet, ViewStyle } from 'react-native';

import { Colors, Typography, Spacing } from '@/styles';
import { useTheme } from '@/hooks/useTheme';

interface LoadingSpinnerProps {
  size?: 'small' | 'large';
  color?: string;
  message?: string;
  fullScreen?: boolean;
  style?: ViewStyle;
  testID?: string;
}

export function LoadingSpinner({
  size = 'large',
  color,
  message,
  fullScreen = false,
  style,
  testID,
}: LoadingSpinnerProps) {
  const { colors } = useTheme();
  const spinnerColor = color || colors.primary;

  const containerStyle = fullScreen ? styles.fullScreenContainer : styles.container;

  return (
    <View 
      style={[containerStyle, style]} 
      testID={testID}
      accessibilityLabel={message || 'Yükleniyor'}
    >
      <ActivityIndicator size={size} color={spinnerColor} />
      {message && (
        <Text style={[styles.message, { color: colors.textSecondary }]}>
          {message}
        </Text>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    alignItems: 'center',
    justifyContent: 'center',
    padding: Spacing.lg,
  },
  fullScreenContainer: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    padding: Spacing.lg,
  },
  message: {
    ...Typography.body,
    marginTop: Spacing.md,
    textAlign: 'center',
  },
});