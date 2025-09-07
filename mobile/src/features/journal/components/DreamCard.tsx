import React from 'react';
import {
  View,
  Text,
  TouchableOpacity,
  StyleSheet,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { formatDistanceToNow } from 'date-fns';
import { tr } from 'date-fns/locale';

import { Colors, Typography, Spacing, BorderRadius, Shadow } from '@/styles';
import { useTheme } from '@/hooks/useTheme';
import { Dream, ThemeCategory } from '@/api/schemas';

interface DreamCardProps {
  dream: Dream;
  onPress?: () => void;
  testID?: string;
}

const themeColors: Record<string, string> = {
  [ThemeCategory.MYSTICAL]: Colors.light.mystical,
  [ThemeCategory.EMOTIONAL]: Colors.light.emotional,
  [ThemeCategory.ADVENTURE]: Colors.light.adventure,
  [ThemeCategory.PEACEFUL]: Colors.light.peaceful,
  [ThemeCategory.FEAR]: Colors.light.error,
  [ThemeCategory.RELATIONSHIP]: Colors.light.secondary,
  [ThemeCategory.WORK]: Colors.light.warning,
  [ThemeCategory.FAMILY]: Colors.light.success,
};

export function DreamCard({ dream, onPress, testID }: DreamCardProps) {
  const { colors } = useTheme();
  
  const handlePress = () => {
    onPress?.();
  };

  const formatDate = (dateString: string) => {
    try {
      return formatDistanceToNow(new Date(dateString), {
        addSuffix: true,
        locale: tr,
      });
    } catch {
      return 'Bilinmeyen tarih';
    }
  };

  const getPreviewText = (content: string, maxLength = 150) => {
    if (content.length <= maxLength) return content;
    return content.substring(0, maxLength) + '...';
  };

  const primaryTheme = dream.analysis?.themes?.[0];
  const themeColor = primaryTheme ? themeColors[primaryTheme.category] || colors.primary : colors.primary;

  return (
    <TouchableOpacity
      style={[
        styles.container,
        {
          backgroundColor: colors.surface,
          borderColor: colors.border,
        },
        Shadow.md,
      ]}
      onPress={handlePress}
      activeOpacity={0.7}
      testID={testID}
      accessibilityLabel={`Rüya: ${getPreviewText(dream.content, 50)}`}
      accessibilityHint="Rüya detaylarını görmek için dokun"
    >
      {/* Header */}
      <View style={styles.header}>
        <View style={styles.dateContainer}>
          <Ionicons name="time-outline" size={16} color={colors.textSecondary} />
          <Text style={[styles.date, { color: colors.textSecondary }]}>
            {formatDate(dream.recordedAt)}
          </Text>
        </View>
        
        <View style={styles.indicators}>
          {dream.audioUrl && (
            <Ionicons name="mic" size={16} color={colors.textSecondary} />
          )}
          {dream.analysis && (
            <Ionicons 
              name="analytics" 
              size={16} 
              color={colors.success}
              style={styles.analysisIcon}
            />
          )}
          {dream.isPrivate && (
            <Ionicons 
              name="lock-closed" 
              size={16} 
              color={colors.textSecondary}
              style={styles.privateIcon}
            />
          )}
        </View>
      </View>

      {/* Content */}
      <Text style={[styles.content, { color: colors.text }]}>
        {getPreviewText(dream.content)}
      </Text>

      {/* Analysis Preview */}
      {dream.analysis && (
        <View style={styles.analysis}>
          {/* Themes */}
          {dream.analysis.themes.length > 0 && (
            <View style={styles.themes}>
              {dream.analysis.themes.slice(0, 3).map((theme, index) => (
                <View
                  key={theme.name}
                  style={[
                    styles.themeTag,
                    {
                      backgroundColor: index === 0 ? `${themeColor}20` : `${colors.textTertiary}10`,
                      borderColor: index === 0 ? themeColor : colors.textTertiary,
                    },
                  ]}
                >
                  <Text
                    style={[
                      styles.themeText,
                      {
                        color: index === 0 ? themeColor : colors.textSecondary,
                      },
                    ]}
                  >
                    {theme.name}
                  </Text>
                </View>
              ))}
            </View>
          )}

          {/* Summary */}
          {dream.analysis.summary && (
            <Text style={[styles.summary, { color: colors.textSecondary }]}>
              {getPreviewText(dream.analysis.summary, 100)}
            </Text>
          )}
        </View>
      )}

      {/* Tags */}
      {dream.tags.length > 0 && (
        <View style={styles.tags}>
          {dream.tags.slice(0, 3).map((tag) => (
            <Text
              key={tag}
              style={[styles.tag, { color: colors.textTertiary }]}
            >
              #{tag}
            </Text>
          ))}
          {dream.tags.length > 3 && (
            <Text style={[styles.tag, { color: colors.textTertiary }]}>
              +{dream.tags.length - 3}
            </Text>
          )}
        </View>
      )}
    </TouchableOpacity>
  );
}

const styles = StyleSheet.create({
  container: {
    marginHorizontal: Spacing.lg,
    marginBottom: Spacing.md,
    padding: Spacing.lg,
    borderRadius: BorderRadius.lg,
    borderWidth: 1,
  },
  header: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: Spacing.md,
  },
  dateContainer: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  date: {
    ...Typography.caption,
    marginLeft: Spacing.xs,
  },
  indicators: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  analysisIcon: {
    marginLeft: Spacing.xs,
  },
  privateIcon: {
    marginLeft: Spacing.xs,
  },
  content: {
    ...Typography.body,
    marginBottom: Spacing.md,
    lineHeight: 22,
  },
  analysis: {
    marginBottom: Spacing.md,
  },
  themes: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    marginBottom: Spacing.sm,
  },
  themeTag: {
    paddingHorizontal: Spacing.sm,
    paddingVertical: Spacing.xs,
    borderRadius: BorderRadius.sm,
    borderWidth: 1,
    marginRight: Spacing.sm,
    marginBottom: Spacing.xs,
  },
  themeText: {
    ...Typography.caption,
    fontWeight: '600',
  },
  summary: {
    ...Typography.bodySmall,
    fontStyle: 'italic',
  },
  tags: {
    flexDirection: 'row',
    flexWrap: 'wrap',
  },
  tag: {
    ...Typography.caption,
    marginRight: Spacing.md,
  },
});