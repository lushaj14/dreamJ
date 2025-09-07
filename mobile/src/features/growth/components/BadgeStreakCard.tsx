import React, { useState, useCallback } from 'react';
import {
  View,
  Text,
  TouchableOpacity,
  StyleSheet,
  ScrollView,
  Dimensions,
  Animated,
} from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import { useStreaks } from '../hooks/useStreaks';
import { BadgeStreakCardProps, UserStreak, UserBadge, STREAK_TYPES, BADGE_RARITIES } from '../types';
import { useTheme } from '../../../shared/hooks/useTheme';

const { width: screenWidth } = Dimensions.get('window');
const BADGE_SIZE = 48;
const STREAK_ITEM_WIDTH = (screenWidth - 64) / 3;

export const BadgeStreakCard: React.FC<BadgeStreakCardProps> = ({
  streaks = [],
  badges = [],
  onStreakTap,
  onBadgeTap,
  showProgress = true,
  className,
}) => {
  const { colors } = useTheme();
  const { getNextMilestone, getMilestoneProgress } = useStreaks();
  const [activeTab, setActiveTab] = useState<'streaks' | 'badges'>('streaks');
  const [animatedValue] = useState(new Animated.Value(0));

  const switchTab = useCallback((tab: 'streaks' | 'badges') => {
    setActiveTab(tab);
    Animated.timing(animatedValue, {
      toValue: tab === 'streaks' ? 0 : 1,
      duration: 200,
      useNativeDriver: true,
    }).start();
  }, [animatedValue]);

  const renderStreakItem = useCallback((streak: UserStreak) => {
    const streakConfig = STREAK_TYPES[streak.streakType];
    const nextMilestone = getNextMilestone?.(streak.streakType);
    const progress = getMilestoneProgress?.(streak.streakType) || 0;
    const canExtend = streak.todayStatus.canExtend;

    return (
      <TouchableOpacity
        key={streak.id}
        style={[
          styles.streakItem,
          { backgroundColor: colors.surface },
          !streak.isActive && styles.inactiveStreak,
        ]}
        onPress={() => onStreakTap?.(streak)}
        activeOpacity={0.8}
      >
        <View style={styles.streakHeader}>
          <Text style={styles.streakIcon}>{streakConfig?.icon || '🔥'}</Text>
          <View style={styles.streakIndicator}>
            {streak.todayStatus.status === 'completed_today' && (
              <View style={[styles.statusDot, { backgroundColor: '#10B981' }]} />
            )}
            {canExtend && (
              <View style={[styles.statusDot, { backgroundColor: '#F59E0B' }]} />
            )}
          </View>
        </View>

        <Text style={[styles.streakCount, { color: colors.text }]}>
          {streak.currentStreak}
        </Text>
        <Text style={[styles.streakLabel, { color: colors.textSecondary }]}>
          {streakConfig?.displayName || 'Seri'}
        </Text>

        {showProgress && nextMilestone && (
          <View style={styles.progressContainer}>
            <View style={[styles.progressTrack, { backgroundColor: colors.border }]}>
              <Animated.View
                style={[
                  styles.progressFill,
                  {
                    backgroundColor: streakConfig?.color || '#4F46E5',
                    width: `${progress * 100}%`,
                  },
                ]}
              />
            </View>
            <Text style={[styles.progressText, { color: colors.textSecondary }]}>
              {nextMilestone} hedefinde
            </Text>
          </View>
        )}
      </TouchableOpacity>
    );
  }, [colors, getNextMilestone, getMilestoneProgress, onStreakTap, showProgress]);

  const renderBadgeItem = useCallback((badge: UserBadge) => {
    const rarityConfig = BADGE_RARITIES[badge.displayInfo.rarity];

    return (
      <TouchableOpacity
        key={badge.id}
        style={[
          styles.badgeItem,
          { backgroundColor: colors.surface, borderColor: badge.displayInfo.color },
        ]}
        onPress={() => onBadgeTap?.(badge)}
        activeOpacity={0.8}
      >
        <LinearGradient
          colors={[`${badge.displayInfo.color}20`, `${badge.displayInfo.color}10`]}
          style={styles.badgeGradient}
        >
          <View style={[styles.badgeIconContainer, { backgroundColor: badge.displayInfo.color }]}>
            <Text style={styles.badgeIcon}>{badge.displayInfo.icon}</Text>
          </View>
          
          <View style={styles.badgeContent}>
            <Text style={[styles.badgeName, { color: colors.text }]} numberOfLines={1}>
              {badge.displayInfo.name}
            </Text>
            <Text style={[styles.badgeDescription, { color: colors.textSecondary }]} numberOfLines={2}>
              {badge.displayInfo.description}
            </Text>
            
            <View style={styles.badgeFooter}>
              <View style={[styles.rarityIndicator, { backgroundColor: rarityConfig.color }]}>
                <Text style={styles.rarityText}>
                  {badge.displayInfo.rarity.toUpperCase()}
                </Text>
              </View>
              {badge.badgeLevel > 1 && (
                <Text style={[styles.badgeLevel, { color: colors.textSecondary }]}>
                  Seviye {badge.badgeLevel}
                </Text>
              )}
            </View>
          </View>
        </LinearGradient>
      </TouchableOpacity>
    );
  }, [colors, onBadgeTap]);

  const sortedBadges = badges.sort((a, b) => {
    // Sort by rarity (legendary first), then by earned date (newest first)
    const rarityA = BADGE_RARITIES[a.displayInfo.rarity].priority;
    const rarityB = BADGE_RARITIES[b.displayInfo.rarity].priority;
    
    if (rarityA !== rarityB) {
      return rarityB - rarityA;
    }
    
    return new Date(b.earnedAt).getTime() - new Date(a.earnedAt).getTime();
  });

  const activeStreaks = streaks.filter(s => s.isActive);
  const hasActiveStreaks = activeStreaks.length > 0;
  const hasRecentBadges = badges.length > 0;

  return (
    <View style={[styles.container, { backgroundColor: colors.surface }]}>
      {/* Header with Tab Switcher */}
      <View style={styles.header}>
        <View style={[styles.tabContainer, { backgroundColor: colors.background }]}>
          <TouchableOpacity
            style={[
              styles.tab,
              activeTab === 'streaks' && { backgroundColor: colors.primary },
            ]}
            onPress={() => switchTab('streaks')}
          >
            <Text
              style={[
                styles.tabText,
                {
                  color: activeTab === 'streaks' ? colors.onPrimary : colors.textSecondary,
                },
              ]}
            >
              Seriler ({activeStreaks.length})
            </Text>
          </TouchableOpacity>
          
          <TouchableOpacity
            style={[
              styles.tab,
              activeTab === 'badges' && { backgroundColor: colors.primary },
            ]}
            onPress={() => switchTab('badges')}
          >
            <Text
              style={[
                styles.tabText,
                {
                  color: activeTab === 'badges' ? colors.onPrimary : colors.textSecondary,
                },
              ]}
            >
              Rozetler ({badges.length})
            </Text>
          </TouchableOpacity>
        </View>
      </View>

      {/* Content */}
      <View style={styles.content}>
        {activeTab === 'streaks' && (
          <View style={styles.streaksContainer}>
            {hasActiveStreaks ? (
              <ScrollView 
                horizontal 
                showsHorizontalScrollIndicator={false}
                contentContainerStyle={styles.streaksScroll}
              >
                {activeStreaks.map(renderStreakItem)}
              </ScrollView>
            ) : (
              <View style={styles.emptyState}>
                <Text style={styles.emptyIcon}>📊</Text>
                <Text style={[styles.emptyTitle, { color: colors.text }]}>
                  Henüz aktif serin yok
                </Text>
                <Text style={[styles.emptyDescription, { color: colors.textSecondary }]}>
                  İlk rüyanı kaydet ve seri oluşturmaya başla!
                </Text>
              </View>
            )}
          </View>
        )}

        {activeTab === 'badges' && (
          <View style={styles.badgesContainer}>
            {hasRecentBadges ? (
              <ScrollView
                showsVerticalScrollIndicator={false}
                contentContainerStyle={styles.badgesScroll}
              >
                {sortedBadges.map(renderBadgeItem)}
              </ScrollView>
            ) : (
              <View style={styles.emptyState}>
                <Text style={styles.emptyIcon}>🏆</Text>
                <Text style={[styles.emptyTitle, { color: colors.text }]}>
                  Henüz rozet yok
                </Text>
                <Text style={[styles.emptyDescription, { color: colors.textSecondary }]}>
                  Aktivitelerinle rozet kazanmaya başla!
                </Text>
              </View>
            )}
          </View>
        )}
      </View>
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    margin: 16,
    borderRadius: 16,
    overflow: 'hidden',
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.1,
    shadowRadius: 4,
    elevation: 3,
  },
  header: {
    padding: 16,
    paddingBottom: 8,
  },
  tabContainer: {
    flexDirection: 'row',
    borderRadius: 8,
    padding: 4,
  },
  tab: {
    flex: 1,
    paddingVertical: 8,
    paddingHorizontal: 12,
    borderRadius: 6,
    alignItems: 'center',
  },
  tabText: {
    fontSize: 14,
    fontWeight: '500',
  },
  content: {
    paddingHorizontal: 16,
    paddingBottom: 16,
    minHeight: 140,
  },

  // Streaks Styles
  streaksContainer: {
    flex: 1,
  },
  streaksScroll: {
    gap: 12,
    paddingHorizontal: 4,
  },
  streakItem: {
    width: STREAK_ITEM_WIDTH,
    padding: 16,
    borderRadius: 12,
    alignItems: 'center',
    borderWidth: 1,
    borderColor: 'transparent',
  },
  inactiveStreak: {
    opacity: 0.6,
  },
  streakHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 8,
  },
  streakIcon: {
    fontSize: 24,
  },
  streakIndicator: {
    marginLeft: 4,
  },
  statusDot: {
    width: 8,
    height: 8,
    borderRadius: 4,
  },
  streakCount: {
    fontSize: 24,
    fontWeight: 'bold',
    marginBottom: 4,
  },
  streakLabel: {
    fontSize: 12,
    textAlign: 'center',
    marginBottom: 8,
  },
  progressContainer: {
    width: '100%',
    alignItems: 'center',
  },
  progressTrack: {
    width: '100%',
    height: 4,
    borderRadius: 2,
    marginBottom: 4,
  },
  progressFill: {
    height: '100%',
    borderRadius: 2,
  },
  progressText: {
    fontSize: 10,
    textAlign: 'center',
  },

  // Badges Styles
  badgesContainer: {
    flex: 1,
  },
  badgesScroll: {
    gap: 12,
  },
  badgeItem: {
    borderRadius: 12,
    borderWidth: 2,
    overflow: 'hidden',
  },
  badgeGradient: {
    flexDirection: 'row',
    padding: 12,
    alignItems: 'center',
  },
  badgeIconContainer: {
    width: BADGE_SIZE,
    height: BADGE_SIZE,
    borderRadius: BADGE_SIZE / 2,
    alignItems: 'center',
    justifyContent: 'center',
  },
  badgeIcon: {
    fontSize: 24,
  },
  badgeContent: {
    flex: 1,
    marginLeft: 12,
  },
  badgeName: {
    fontSize: 16,
    fontWeight: '600',
    marginBottom: 4,
  },
  badgeDescription: {
    fontSize: 12,
    lineHeight: 16,
    marginBottom: 8,
  },
  badgeFooter: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  rarityIndicator: {
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 4,
  },
  rarityText: {
    fontSize: 10,
    fontWeight: '600',
    color: 'white',
  },
  badgeLevel: {
    fontSize: 10,
    fontWeight: '500',
  },

  // Empty State
  emptyState: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: 20,
  },
  emptyIcon: {
    fontSize: 48,
    marginBottom: 12,
  },
  emptyTitle: {
    fontSize: 16,
    fontWeight: '600',
    marginBottom: 8,
  },
  emptyDescription: {
    fontSize: 14,
    textAlign: 'center',
    lineHeight: 20,
  },
});