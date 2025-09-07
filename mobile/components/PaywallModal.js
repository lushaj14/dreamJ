import React from 'react';
import {
  Modal,
  View,
  Text,
  StyleSheet,
  TouchableOpacity,
  ScrollView,
  SafeAreaView,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { usePremium } from '../context/PremiumContext';

export default function PaywallModal({ visible, onClose, feature = 'general' }) {
  const { subscribeToPremium } = usePremium();

  const features = [
    { icon: 'infinite', text: 'Sınırsız rüya kaydı' },
    { icon: 'analytics', text: 'Gelişmiş AI analizleri' },
    { icon: 'images', text: 'Sınırsız görsel kart oluşturma' },
    { icon: 'eye-off', text: 'Reklamsız deneyim' },
    { icon: 'star', text: 'Özel topluluk odaları' },
    { icon: 'cloud', text: 'Sınırsız bulut depolama' },
    { icon: 'trending-up', text: 'Detaylı içgörüler ve trendler' },
    { icon: 'shield-checkmark', text: 'Öncelikli destek' },
  ];

  const plans = [
    {
      id: 'monthly',
      name: 'Aylık',
      price: '₺49.99',
      period: '/ay',
      savings: null,
      popular: false,
    },
    {
      id: 'yearly',
      name: 'Yıllık',
      price: '₺399.99',
      period: '/yıl',
      savings: '%33 tasarruf',
      popular: true,
    },
  ];

  const handleSubscribe = async (planId) => {
    const result = await subscribeToPremium(planId);
    if (result.success) {
      onClose();
    }
  };

  return (
    <Modal
      animationType="slide"
      transparent={false}
      visible={visible}
      onRequestClose={onClose}
    >
      <SafeAreaView style={styles.container}>
        <ScrollView contentContainerStyle={styles.scrollContent}>
          <TouchableOpacity style={styles.closeButton} onPress={onClose}>
            <Ionicons name="close" size={28} color="#fff" />
          </TouchableOpacity>

          <View style={styles.header}>
            <View style={styles.crown}>
              <Ionicons name="diamond" size={48} color="#ffd700" />
            </View>
            <Text style={styles.title}>DreamJournal Premium</Text>
            <Text style={styles.subtitle}>
              Rüya deneyiminizi bir üst seviyeye taşıyın
            </Text>
          </View>

          <View style={styles.featuresContainer}>
            <Text style={styles.featuresTitle}>Premium Özellikler</Text>
            {features.map((feature, index) => (
              <View key={index} style={styles.featureItem}>
                <Ionicons name={feature.icon} size={24} color="#8b7fdf" />
                <Text style={styles.featureText}>{feature.text}</Text>
              </View>
            ))}
          </View>

          <View style={styles.plansContainer}>
            {plans.map((plan) => (
              <TouchableOpacity
                key={plan.id}
                style={[styles.planCard, plan.popular && styles.planCardPopular]}
                onPress={() => handleSubscribe(plan.id)}
              >
                {plan.popular && (
                  <View style={styles.popularBadge}>
                    <Text style={styles.popularText}>EN POPÜLER</Text>
                  </View>
                )}
                <Text style={styles.planName}>{plan.name}</Text>
                <View style={styles.priceContainer}>
                  <Text style={styles.planPrice}>{plan.price}</Text>
                  <Text style={styles.planPeriod}>{plan.period}</Text>
                </View>
                {plan.savings && (
                  <View style={styles.savingsBadge}>
                    <Text style={styles.savingsText}>{plan.savings}</Text>
                  </View>
                )}
                <View style={styles.subscribeButton}>
                  <Text style={styles.subscribeButtonText}>Başla</Text>
                </View>
              </TouchableOpacity>
            ))}
          </View>

          <View style={styles.trialInfo}>
            <Ionicons name="checkmark-circle" size={20} color="#4caf50" />
            <Text style={styles.trialText}>7 gün ücretsiz deneme</Text>
          </View>

          <Text style={styles.termsText}>
            İptal etmek istediğinizde kolayca iptal edebilirsiniz.{'\n'}
            Deneme süresi bitiminde ücretlendirileceksiniz.
          </Text>

          <TouchableOpacity style={styles.restoreButton} onPress={() => {}}>
            <Text style={styles.restoreButtonText}>Satın Alımları Geri Yükle</Text>
          </TouchableOpacity>
        </ScrollView>
      </SafeAreaView>
    </Modal>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#0a0118',
  },
  scrollContent: {
    paddingBottom: 40,
  },
  closeButton: {
    position: 'absolute',
    top: 20,
    right: 20,
    zIndex: 1,
    padding: 8,
  },
  header: {
    alignItems: 'center',
    paddingTop: 40,
    paddingBottom: 30,
  },
  crown: {
    width: 80,
    height: 80,
    borderRadius: 40,
    backgroundColor: 'rgba(255, 215, 0, 0.1)',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 20,
  },
  title: {
    fontSize: 28,
    fontWeight: 'bold',
    color: '#fff',
    marginBottom: 8,
  },
  subtitle: {
    fontSize: 16,
    color: '#8b7fdf',
    textAlign: 'center',
    paddingHorizontal: 40,
  },
  featuresContainer: {
    paddingHorizontal: 20,
    marginBottom: 30,
  },
  featuresTitle: {
    fontSize: 18,
    fontWeight: '600',
    color: '#fff',
    marginBottom: 20,
    textAlign: 'center',
  },
  featureItem: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#1a0f2e',
    borderRadius: 12,
    padding: 16,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: '#2d1f4e',
  },
  featureText: {
    flex: 1,
    marginLeft: 16,
    fontSize: 15,
    color: '#fff',
  },
  plansContainer: {
    flexDirection: 'row',
    paddingHorizontal: 20,
    gap: 12,
    marginBottom: 30,
  },
  planCard: {
    flex: 1,
    backgroundColor: '#1a0f2e',
    borderRadius: 16,
    padding: 20,
    borderWidth: 2,
    borderColor: '#2d1f4e',
    alignItems: 'center',
  },
  planCardPopular: {
    borderColor: '#6b5dd3',
    backgroundColor: '#2a1f4e',
  },
  popularBadge: {
    position: 'absolute',
    top: -12,
    backgroundColor: '#6b5dd3',
    paddingHorizontal: 12,
    paddingVertical: 4,
    borderRadius: 12,
  },
  popularText: {
    color: '#fff',
    fontSize: 11,
    fontWeight: '600',
  },
  planName: {
    fontSize: 16,
    color: '#8b7fdf',
    marginBottom: 12,
    fontWeight: '600',
  },
  priceContainer: {
    flexDirection: 'row',
    alignItems: 'baseline',
    marginBottom: 8,
  },
  planPrice: {
    fontSize: 24,
    fontWeight: 'bold',
    color: '#fff',
  },
  planPeriod: {
    fontSize: 14,
    color: '#8b7fdf',
    marginLeft: 4,
  },
  savingsBadge: {
    backgroundColor: '#4caf50',
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 8,
    marginBottom: 16,
  },
  savingsText: {
    color: '#fff',
    fontSize: 12,
    fontWeight: '600',
  },
  subscribeButton: {
    backgroundColor: '#6b5dd3',
    paddingHorizontal: 24,
    paddingVertical: 10,
    borderRadius: 20,
    marginTop: 8,
  },
  subscribeButtonText: {
    color: '#fff',
    fontSize: 14,
    fontWeight: '600',
  },
  trialInfo: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    marginBottom: 16,
  },
  trialText: {
    color: '#4caf50',
    fontSize: 16,
    fontWeight: '600',
  },
  termsText: {
    textAlign: 'center',
    color: '#6b6b6b',
    fontSize: 12,
    paddingHorizontal: 40,
    marginBottom: 20,
    lineHeight: 18,
  },
  restoreButton: {
    alignSelf: 'center',
    padding: 12,
  },
  restoreButtonText: {
    color: '#8b7fdf',
    fontSize: 14,
    textDecorationLine: 'underline',
  },
});