import React from 'react';
import { View, Text, StyleSheet } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { FormattedMessage } from 'react-intl';

import { Colors, Typography, Spacing } from '@/styles';
import { useTheme } from '@/hooks/useTheme';
import { EmptyState } from '@/components/EmptyState';

export function CommunityScreen() {
  const { colors } = useTheme();

  return (
    <SafeAreaView style={[styles.container, { backgroundColor: colors.background }]}>
      <View style={styles.header}>
        <Text style={[styles.title, { color: colors.text }]}>
          <FormattedMessage id="community.title" />
        </Text>
      </View>
      
      <EmptyState
        title="Topluluk geliyor yakında"
        message="Diğer kullanıcılarla rüyalarınızı paylaşabileceğiniz ve benzer deneyimleri keşfedebileceğiniz topluluk özelliği yakında aktif olacak."
        iconName="people-outline"
      />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
  },
  header: {
    padding: Spacing.lg,
    paddingBottom: Spacing.md,
  },
  title: {
    ...Typography.h1,
  },
});