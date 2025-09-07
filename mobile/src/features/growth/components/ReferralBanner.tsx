import React, { useState, useCallback } from 'react';
import {
  View,
  Text,
  TouchableOpacity,
  StyleSheet,
  Animated,
  Dimensions,
} from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import { Ionicons } from '@expo/vector-icons';
import { useReferrals } from '../hooks/useReferrals';
import { ReferralBannerProps } from '../types';
import { useTheme } from '../../../shared/hooks/useTheme';

const { width: screenWidth } = Dimensions.get('window');

export const ReferralBanner: React.FC<ReferralBannerProps> = ({
  onCreateReferral,
  onShareReferral,
  className,
  variant = 'expanded',
}) => {
  const { colors } = useTheme();
  const {
    referralLinks,
    referralStats,
    isLoading,
    getPrimaryReferralLink,
    shareReferralLink,
    createReferralLink,
  } = useReferrals();

  const [isExpanded, setIsExpanded] = useState(variant === 'expanded');
  const [animatedValue] = useState(new Animated.Value(variant === 'expanded' ? 1 : 0));

  const primaryLink = getPrimaryReferralLink();
  const hasActiveLink = !!primaryLink;

  const toggleExpanded = useCallback(() => {
    const newExpanded = !isExpanded;
    setIsExpanded(newExpanded);

    Animated.timing(animatedValue, {
      toValue: newExpanded ? 1 : 0,
      duration: 300,
      useNativeDriver: false,
    }).start();
  }, [isExpanded, animatedValue]);

  const handleCreateAndShare = useCallback(async () => {
    try {
      let linkToShare = primaryLink;
      
      if (!linkToShare) {
        // Create a new referral link
        linkToShare = await createReferralLink({
          campaign: 'banner_share',
          source: 'app',
        });
      }

      if (linkToShare) {
        onShareReferral(linkToShare);
        await shareReferralLink(linkToShare);
      }
    } catch (error) {
      console.error('Failed to create/share referral:', error);
    }
  }, [primaryLink, createReferralLink, onShareReferral, shareReferralLink]);

  const handleManageReferrals = useCallback(() => {
    onCreateReferral();
  }, [onCreateReferral]);

  if (variant === 'compact') {
    return (
      <TouchableOpacity
        style={[styles.compactContainer, { backgroundColor: colors.surface }]}
        onPress={handleCreateAndShare}
        disabled={isLoading}
      >
        <LinearGradient
          colors={['#667eea', '#764ba2']}
          start={{ x: 0, y: 0 }}
          end={{ x: 1, y: 1 }}
          style={styles.compactGradient}
        >
          <Ionicons name="gift" size={20} color="white" />
          <Text style={styles.compactText}>
            Arkadaş davet et, premium kazan
          </Text>
          <Ionicons name="chevron-forward" size={20} color="white" />
        </LinearGradient>
      </TouchableOpacity>
    );
  }

  const expandedHeight = animatedValue.interpolate({
    inputRange: [0, 1],
    outputRange: [80, 180],
  });

  const contentOpacity = animatedValue.interpolate({
    inputRange: [0, 0.5, 1],
    outputRange: [0, 0, 1],
  });

  return (
    <Animated.View
      style={[
        styles.container,
        { backgroundColor: colors.surface, height: expandedHeight },
        className && { className },
      ]}
    >
      <LinearGradient
        colors={['#667eea', '#764ba2']}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={styles.gradient}
      >
        {/* Header - Always visible */}
        <TouchableOpacity
          style={styles.header}
          onPress={toggleExpanded}
          activeOpacity={0.8}
        >
          <View style={styles.headerLeft}>
            <Ionicons name="gift" size={24} color="white" />
            <View style={styles.headerText}>
              <Text style={styles.title}>Arkadaş Davet Et</Text>
              <Text style={styles.subtitle}>
                {hasActiveLink ? 'Premium günler kazan' : 'Hemen başla'}
              </Text>
            </View>
          </View>
          <Animated.View
            style={{
              transform: [{
                rotate: animatedValue.interpolate({
                  inputRange: [0, 1],
                  outputRange: ['0deg', '180deg'],
                }),
              }],
            }}
          >
            <Ionicons name="chevron-down" size={20} color="white" />
          </Animated.View>
        </TouchableOpacity>

        {/* Expanded Content */}
        <Animated.View
          style={[
            styles.expandedContent,
            { opacity: contentOpacity },
          ]}
          pointerEvents={isExpanded ? 'auto' : 'none'}
        >
          {/* Stats Row */}
          {referralStats && (
            <View style={styles.statsRow}>
              <View style={styles.statItem}>
                <Text style={styles.statNumber}>
                  {referralStats.successfulReferrals}
                </Text>
                <Text style={styles.statLabel}>Başarılı</Text>
              </View>
              <View style={styles.statItem}>
                <Text style={styles.statNumber}>
                  {referralStats.totalRewardDays}
                </Text>
                <Text style={styles.statLabel}>Toplam Gün</Text>
              </View>
              <View style={styles.statItem}>
                <Text style={styles.statNumber}>
                  {Math.round(referralStats.conversionRate * 100)}%
                </Text>
                <Text style={styles.statLabel}>Dönüşüm</Text>
              </View>
            </View>
          )}

          {/* Action Buttons */}
          <View style={styles.actionButtons}>
            <TouchableOpacity
              style={[styles.actionButton, styles.primaryButton]}
              onPress={handleCreateAndShare}
              disabled={isLoading}
            >
              <Ionicons name="share" size={20} color="white" />
              <Text style={styles.buttonText}>
                {hasActiveLink ? 'Paylaş' : 'Oluştur & Paylaş'}
              </Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={[styles.actionButton, styles.secondaryButton]}
              onPress={handleManageReferrals}
              disabled={isLoading}
            >
              <Ionicons name="settings" size={20} color="rgba(255,255,255,0.8)" />
              <Text style={[styles.buttonText, styles.secondaryButtonText]}>
                Yönet
              </Text>
            </TouchableOpacity>
          </View>

          {/* Reward Info */}
          <View style={styles.rewardInfo}>
            <Ionicons name="information-circle" size={16} color="rgba(255,255,255,0.7)" />
            <Text style={styles.rewardText}>
              Her başarılı davet için 7 gün premium kazanın
            </Text>
          </View>
        </Animated.View>
      </LinearGradient>
    </Animated.View>
  );
};

const styles = StyleSheet.create({
  container: {
    marginHorizontal: 16,
    marginVertical: 8,
    borderRadius: 16,
    overflow: 'hidden',
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.1,
    shadowRadius: 8,
    elevation: 4,
  },
  gradient: {
    flex: 1,
    padding: 16,
  },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  headerLeft: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  headerText: {
    marginLeft: 12,
  },
  title: {
    fontSize: 18,
    fontWeight: '600',
    color: 'white',
  },
  subtitle: {
    fontSize: 14,
    color: 'rgba(255,255,255,0.8)',
    marginTop: 2,
  },
  expandedContent: {
    flex: 1,
    justifyContent: 'space-between',
    marginTop: 16,
  },
  statsRow: {
    flexDirection: 'row',
    justifyContent: 'space-around',
    marginBottom: 16,
  },
  statItem: {
    alignItems: 'center',
  },
  statNumber: {
    fontSize: 20,
    fontWeight: 'bold',
    color: 'white',
  },
  statLabel: {
    fontSize: 12,
    color: 'rgba(255,255,255,0.7)',
    marginTop: 2,
  },
  actionButtons: {
    flexDirection: 'row',
    gap: 8,
    marginBottom: 12,
  },
  actionButton: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: 10,
    paddingHorizontal: 16,
    borderRadius: 8,
    gap: 8,
  },
  primaryButton: {
    backgroundColor: 'rgba(255,255,255,0.2)',
  },
  secondaryButton: {
    backgroundColor: 'rgba(255,255,255,0.1)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.3)',
  },
  buttonText: {
    fontSize: 14,
    fontWeight: '600',
    color: 'white',
  },
  secondaryButtonText: {
    color: 'rgba(255,255,255,0.8)',
  },
  rewardInfo: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  rewardText: {
    fontSize: 12,
    color: 'rgba(255,255,255,0.7)',
    flex: 1,
  },
  // Compact variant styles
  compactContainer: {
    marginHorizontal: 16,
    marginVertical: 4,
    borderRadius: 12,
    overflow: 'hidden',
    height: 56,
  },
  compactGradient: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 16,
    gap: 12,
  },
  compactText: {
    flex: 1,
    fontSize: 14,
    fontWeight: '500',
    color: 'white',
  },
});