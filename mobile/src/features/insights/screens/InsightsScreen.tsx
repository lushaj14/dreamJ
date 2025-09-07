import React from 'react';
import { View, Text, StyleSheet, ScrollView } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { FormattedMessage } from 'react-intl';

import { Colors, Typography, Spacing, BorderRadius } from '@/styles';
import { useTheme } from '@/hooks/useTheme';
import { EmptyState } from '@/components/EmptyState';

export function InsightsScreen() {
  const { colors } = useTheme();

  return (
    <SafeAreaView style={[styles.container, { backgroundColor: colors.background }]}>
      <ScrollView style={styles.scrollView}>
        <View style={styles.header}>
          <Text style={[styles.title, { color: colors.text }]}>
            <FormattedMessage id="insights.title" />
          </Text>
        </View>

        {/* Placeholder cards */}
        <View style={styles.content}>
          <View style={[styles.card, { backgroundColor: colors.surface }]}>
            <Text style={[styles.cardTitle, { color: colors.text }]}>
              📊 Yıllık Rapor
            </Text>
            <Text style={[styles.cardSubtitle, { color: colors.textSecondary }]}>
              Rüya temalarınızın yıllık analizi yakında...
            </Text>
          </View>

          <View style={[styles.card, { backgroundColor: colors.surface }]}>
            <Text style={[styles.cardTitle, { color: colors.text }]}>
              🌙 Aylık Özet
            </Text>
            <Text style={[styles.cardSubtitle, { color: colors.textSecondary }]}>
              Bu ayın rüya trendleri ve istatistikleri
            </Text>
          </View>

          <View style={[styles.card, { backgroundColor: colors.surface }]}>
            <Text style={[styles.cardTitle, { color: colors.text }]}>
              💭 Tema Analizi
            </Text>
            <Text style={[styles.cardSubtitle, { color: colors.textSecondary }]}>
              En çok görülen rüya temaları ve anlamları
            </Text>
          </View>
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
  },
  scrollView: {
    flex: 1,
  },
  header: {
    padding: Spacing.lg,
    paddingBottom: Spacing.md,
  },
  title: {
    ...Typography.h1,
  },
  content: {
    padding: Spacing.lg,
    paddingTop: 0,
  },
  card: {
    padding: Spacing.lg,
    borderRadius: BorderRadius.lg,
    marginBottom: Spacing.md,
  },
  cardTitle: {
    ...Typography.h4,
    marginBottom: Spacing.sm,
  },
  cardSubtitle: {
    ...Typography.body,
  },
});