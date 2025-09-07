import React, { useCallback } from 'react';
import { View, Text, TouchableOpacity, StyleSheet, Image } from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import { useNavigation } from '@react-navigation/native';
import { HouseAdCampaign, AdPlacement } from '../model/types';
import { useAdRemoteConfig } from '../hooks/useAdRemoteConfig';
import { useAdsStore } from '../store/ads.slice';

interface HouseAdNativeProps {
  campaign: HouseAdCampaign;
  placement: AdPlacement;
  style?: any;
  testID?: string;
}

export const HouseAdNative: React.FC<HouseAdNativeProps> = ({
  campaign,
  placement,
  style,
  testID,
}) => {
  const navigation = useNavigation();
  const { sendAdEvent } = useAdRemoteConfig();
  const { dismissHouseAd, incrementSessionMetric } = useAdsStore();

  const handlePress = useCallback(() => {
    // Send click event
    sendAdEvent({
      type: 'click',
      adType: 'house',
      placement,
      metadata: {
        campaignId: campaign.id,
        campaignType: campaign.type,
      },
    });

    // Navigate based on campaign target action
    switch (campaign.targetAction) {
      case 'premium_upgrade':
        navigation.navigate('PremiumUpgrade' as never);
        break;
      case 'profile_settings':
        navigation.navigate('Profile' as never, { screen: 'Settings' } as never);
        break;
      case 'feature_tour':
        navigation.navigate('FeatureTour' as never);
        break;
      default:
        console.warn('Unknown house ad target action:', campaign.targetAction);
    }
  }, [campaign, placement, navigation, sendAdEvent]);

  const handleClose = useCallback(() => {
    dismissHouseAd(campaign.id);
    
    sendAdEvent({
      type: 'close',
      adType: 'house',
      placement,
      metadata: {
        campaignId: campaign.id,
        campaignType: campaign.type,
      },
    });
  }, [campaign.id, placement, dismissHouseAd, sendAdEvent]);

  // Send impression event when component mounts
  React.useEffect(() => {
    sendAdEvent({
      type: 'impression',
      adType: 'house',
      placement,
      metadata: {
        campaignId: campaign.id,
        campaignType: campaign.type,
      },
    });

    incrementSessionMetric('nativeImpressions');
    incrementSessionMetric('totalImpressions');
  }, [campaign.id, placement, sendAdEvent, incrementSessionMetric]);

  const getGradientColors = () => {
    switch (campaign.type) {
      case 'premium_upgrade':
        return ['#6366f1', '#8b5cf6'];
      case 'feature_highlight':
        return ['#10b981', '#06b6d4'];
      case 'retention':
        return ['#f59e0b', '#ef4444'];
      default:
        return ['#6366f1', '#8b5cf6'];
    }
  };

  const getFeatureList = () => {
    switch (campaign.type) {
      case 'premium_upgrade':
        return ['Watermark-free sharing', 'Unlimited dream analysis', 'Premium insights', 'Advanced features'];
      case 'feature_highlight':
        return ['AI dream analysis', 'Mood tracking', 'Dream patterns', 'Community sharing'];
      case 'retention':
        return ['Track dream themes', 'Monthly reports', 'Personalized insights', 'Dream journal'];
      default:
        return ['Enhanced features', 'Better experience', 'More insights', 'Premium content'];
    }
  };

  return (
    <View style={[styles.container, style]} testID={testID}>
      <TouchableOpacity
        style={styles.touchable}
        onPress={handlePress}
        activeOpacity={0.9}
      >
        <LinearGradient
          colors={getGradientColors()}
          start={{ x: 0, y: 0 }}
          end={{ x: 1, y: 1 }}
          style={styles.gradient}
        >
          <View style={styles.header}>
            <Text style={styles.sponsoredLabel}>DreamJournal Premium</Text>
            <TouchableOpacity
              style={styles.closeButton}
              onPress={handleClose}
              hitSlop={{ top: 10, bottom: 10, left: 10, right: 10 }}
            >
              <Text style={styles.closeText}>×</Text>
            </TouchableOpacity>
          </View>

          <View style={styles.content}>
            <View style={styles.iconContainer}>
              {campaign.imageUrl ? (
                <Image source={{ uri: campaign.imageUrl }} style={styles.campaignIcon} />
              ) : (
                <View style={styles.defaultIcon}>
                  <Text style={styles.defaultIconText}>👑</Text>
                </View>
              )}
            </View>

            <View style={styles.textContent}>
              <Text style={styles.title}>{campaign.title}</Text>
              <Text style={styles.description}>{campaign.description}</Text>
            </View>
          </View>

          <View style={styles.features}>
            {getFeatureList().slice(0, 2).map((feature, index) => (
              <View key={index} style={styles.feature}>
                <Text style={styles.featureIcon}>✓</Text>
                <Text style={styles.featureText}>{feature}</Text>
              </View>
            ))}
          </View>

          <View style={styles.footer}>
            <View style={styles.priceContainer}>
              <Text style={styles.priceLabel}>Free Trial</Text>
              <Text style={styles.priceValue}>7 days</Text>
            </View>
            <View style={styles.ctaButton}>
              <Text style={styles.ctaText}>{campaign.ctaText}</Text>
            </View>
          </View>
        </LinearGradient>
      </TouchableOpacity>
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    marginVertical: 8,
    borderRadius: 16,
    overflow: 'hidden',
    elevation: 6,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.3,
    shadowRadius: 8,
  },
  touchable: {
    flex: 1,
  },
  gradient: {
    padding: 20,
  },
  header: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 16,
  },
  sponsoredLabel: {
    fontSize: 12,
    color: 'rgba(255, 255, 255, 0.8)',
    fontWeight: '500',
    textTransform: 'uppercase',
    letterSpacing: 0.5,
  },
  closeButton: {
    width: 24,
    height: 24,
    borderRadius: 12,
    backgroundColor: 'rgba(0, 0, 0, 0.3)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  closeText: {
    color: '#fff',
    fontSize: 16,
    fontWeight: 'bold',
    lineHeight: 16,
  },
  content: {
    flexDirection: 'row',
    marginBottom: 16,
  },
  iconContainer: {
    marginRight: 16,
  },
  campaignIcon: {
    width: 64,
    height: 64,
    borderRadius: 16,
    backgroundColor: 'rgba(255, 255, 255, 0.2)',
  },
  defaultIcon: {
    width: 64,
    height: 64,
    borderRadius: 16,
    backgroundColor: 'rgba(255, 255, 255, 0.2)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  defaultIconText: {
    fontSize: 32,
  },
  textContent: {
    flex: 1,
    justifyContent: 'center',
  },
  title: {
    fontSize: 20,
    fontWeight: '700',
    color: '#fff',
    marginBottom: 8,
    lineHeight: 24,
  },
  description: {
    fontSize: 14,
    color: 'rgba(255, 255, 255, 0.9)',
    lineHeight: 18,
  },
  features: {
    marginBottom: 20,
  },
  feature: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 8,
  },
  featureIcon: {
    color: '#fff',
    fontSize: 16,
    marginRight: 12,
    fontWeight: 'bold',
  },
  featureText: {
    color: 'rgba(255, 255, 255, 0.9)',
    fontSize: 14,
    flex: 1,
  },
  footer: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  priceContainer: {
    flex: 1,
  },
  priceLabel: {
    color: 'rgba(255, 255, 255, 0.8)',
    fontSize: 12,
    marginBottom: 2,
  },
  priceValue: {
    color: '#fff',
    fontSize: 16,
    fontWeight: '600',
  },
  ctaButton: {
    backgroundColor: 'rgba(255, 255, 255, 0.2)',
    paddingHorizontal: 24,
    paddingVertical: 12,
    borderRadius: 24,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.3)',
  },
  ctaText: {
    color: '#fff',
    fontSize: 16,
    fontWeight: '600',
    textAlign: 'center',
  },
});

export default HouseAdNative;