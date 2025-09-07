import React, { useCallback } from 'react';
import { View, Text, TouchableOpacity, StyleSheet, Image } from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import { useNavigation } from '@react-navigation/native';
import { HouseAdCampaign, AdPlacement } from '../model/types';
import { useAdRemoteConfig } from '../hooks/useAdRemoteConfig';
import { useAdsStore } from '../store/ads.slice';

interface HouseAdBannerProps {
  campaign: HouseAdCampaign;
  placement: AdPlacement;
  style?: any;
  testID?: string;
}

export const HouseAdBanner: React.FC<HouseAdBannerProps> = ({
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

    incrementSessionMetric('bannerImpressions');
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

  const getIcon = () => {
    switch (campaign.type) {
      case 'premium_upgrade':
        return '👑';
      case 'feature_highlight':
        return '✨';
      case 'retention':
        return '🎯';
      default:
        return '🌟';
    }
  };

  return (
    <View style={[styles.container, style]} testID={testID}>
      <LinearGradient
        colors={getGradientColors()}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 0 }}
        style={styles.gradient}
      >
        <TouchableOpacity
          style={styles.content}
          onPress={handlePress}
          activeOpacity={0.8}
        >
          {campaign.imageUrl ? (
            <Image source={{ uri: campaign.imageUrl }} style={styles.image} />
          ) : (
            <Text style={styles.icon}>{getIcon()}</Text>
          )}
          
          <View style={styles.textContainer}>
            <Text style={styles.title} numberOfLines={1}>
              {campaign.title}
            </Text>
            <Text style={styles.description} numberOfLines={1}>
              {campaign.description}
            </Text>
          </View>
          
          <View style={styles.ctaContainer}>
            <Text style={styles.ctaText}>{campaign.ctaText}</Text>
          </View>
        </TouchableOpacity>

        <TouchableOpacity
          style={styles.closeButton}
          onPress={handleClose}
          hitSlop={{ top: 10, bottom: 10, left: 10, right: 10 }}
        >
          <Text style={styles.closeText}>×</Text>
        </TouchableOpacity>
      </LinearGradient>
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    borderRadius: 8,
    overflow: 'hidden',
    elevation: 3,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.25,
    shadowRadius: 4,
  },
  gradient: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  content: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
  },
  image: {
    width: 32,
    height: 32,
    borderRadius: 16,
    marginRight: 12,
  },
  icon: {
    fontSize: 24,
    marginRight: 12,
  },
  textContainer: {
    flex: 1,
    marginRight: 12,
  },
  title: {
    color: '#fff',
    fontSize: 14,
    fontWeight: '600',
    marginBottom: 2,
  },
  description: {
    color: 'rgba(255, 255, 255, 0.8)',
    fontSize: 12,
  },
  ctaContainer: {
    backgroundColor: 'rgba(255, 255, 255, 0.2)',
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 16,
  },
  ctaText: {
    color: '#fff',
    fontSize: 12,
    fontWeight: '600',
  },
  closeButton: {
    width: 24,
    height: 24,
    borderRadius: 12,
    backgroundColor: 'rgba(0, 0, 0, 0.3)',
    alignItems: 'center',
    justifyContent: 'center',
    marginLeft: 8,
  },
  closeText: {
    color: '#fff',
    fontSize: 16,
    fontWeight: 'bold',
    lineHeight: 16,
  },
});

export default HouseAdBanner;