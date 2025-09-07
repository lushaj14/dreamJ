import React, { useRef, useState, useEffect } from 'react';
import {
  View,
  Text,
  StyleSheet,
  TouchableOpacity,
  Alert,
  Share,
  Modal,
  ScrollView,
  SafeAreaView,
  Platform,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { usePremium } from '../context/PremiumContext';

const cardTemplates = [
  {
    id: 'midnight',
    name: 'Gece Mavisi',
    background: 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
    textColor: '#fff',
    accentColor: '#ffd700',
    free: true,
  },
  {
    id: 'dream',
    name: 'Rüya Bulutu',
    background: 'linear-gradient(135deg, #fa709a 0%, #fee140 100%)',
    textColor: '#333',
    accentColor: '#fff',
    free: true,
  },
  {
    id: 'cosmic',
    name: 'Kozmik',
    background: 'linear-gradient(135deg, #0a0118 0%, #2d1f4e 50%, #6b5dd3 100%)',
    textColor: '#fff',
    accentColor: '#8b7fdf',
    free: false,
  },
  {
    id: 'aurora',
    name: 'Aurora',
    background: 'linear-gradient(135deg, #00d2ff 0%, #3a7bd5 50%, #00d2ff 100%)',
    textColor: '#fff',
    accentColor: '#fff',
    free: false,
  },
];

export default function ShareCard({ dream, visible, onClose }) {
  const viewShotRef = useRef();
  const { isPremium, checkFeatureLimit, incrementFeatureUsage } = usePremium();
  const [selectedTemplate, setSelectedTemplate] = useState(cardTemplates[0]);
  const [saving, setSaving] = useState(false);
  const [showPaywall, setShowPaywall] = useState(false);

  // Don't load native modules on web
  const isWeb = Platform.OS === 'web';

  const getMoodEmoji = (mood) => {
    const moods = {
      happy: '😊',
      sad: '😔',
      scared: '😨',
      angry: '😡',
      calm: '😴',
      confused: '🤔',
      love: '😍',
      confident: '😎',
    };
    return moods[mood] || '😐';
  };

  const selectTemplate = async (template) => {
    if (!template.free && !isPremium) {
      setShowPaywall(true);
      return;
    }
    setSelectedTemplate(template);
  };

  const captureAndShare = async () => {
    if (Platform.OS === 'web') {
      Alert.alert('Bilgi', 'Bu özellik sadece mobil cihazlarda kullanılabilir');
      return;
    }

    try {
      // Check premium limits
      const canShare = await checkFeatureLimit('shareCards');
      if (!canShare.allowed) {
        if (canShare.reason === 'premium_only' || canShare.reason === 'limit_reached') {
          setShowPaywall(true);
          return;
        }
      }

      setSaving(true);
      
      // Capture the view
      const uri = await viewShotRef.current.capture();
      
      // Request permissions
      const { status } = await MediaLibrary.requestPermissionsAsync();
      if (status !== 'granted') {
        Alert.alert('Hata', 'Galeri erişimi için izin gerekli');
        return;
      }

      // Save to gallery
      const asset = await MediaLibrary.createAssetAsync(uri);
      
      // Increment usage if not premium
      if (!isPremium) {
        await incrementFeatureUsage('shareCards');
      }

      // Share options
      Alert.alert(
        'Başarılı',
        'Görsel galeriye kaydedildi',
        [
          {
            text: 'Paylaş',
            onPress: async () => {
              if (await Sharing.isAvailableAsync()) {
                await Sharing.shareAsync(uri);
              } else {
                await Share.share({
                  message: `DreamJournal'dan bir rüya paylaşımı 🌙\n\n"${dream.title}"\n\n${dream.content.substring(0, 100)}...`,
                });
              }
            },
          },
          { text: 'Tamam' },
        ]
      );
    } catch (error) {
      console.error('Share error:', error);
      Alert.alert('Hata', 'Görsel oluşturulamadı');
    } finally {
      setSaving(false);
    }
  };

  const getTemplateBackground = (template) => {
    // For demo purposes, using solid colors instead of gradients
    const backgrounds = {
      midnight: '#667eea',
      dream: '#fa709a',
      cosmic: '#2d1f4e',
      aurora: '#3a7bd5',
    };
    return backgrounds[template.id] || '#667eea';
  };

  if (!dream) return null;

  return (
    <Modal
      animationType="slide"
      transparent={false}
      visible={visible}
      onRequestClose={onClose}
    >
      <SafeAreaView style={styles.container}>
        <View style={styles.header}>
          <TouchableOpacity onPress={onClose}>
            <Ionicons name="close" size={28} color="#fff" />
          </TouchableOpacity>
          <Text style={styles.headerTitle}>Paylaşım Kartı</Text>
          <TouchableOpacity onPress={captureAndShare} disabled={saving}>
            {saving ? (
              <Text style={styles.saveText}>Kaydediliyor...</Text>
            ) : (
              <Ionicons name="share" size={24} color="#8b7fdf" />
            )}
          </TouchableOpacity>
        </View>

        <ScrollView contentContainerStyle={styles.content}>
          {/* Card Preview */}
          <View style={styles.cardContainer}>
            <View ref={!isWeb ? viewShotRef : null} style={[styles.card, { backgroundColor: getTemplateBackground(selectedTemplate) }]}>
              {!isPremium && (
                <View style={styles.watermark}>
                  <Text style={styles.watermarkText}>DreamJournal</Text>
                </View>
              )}
              
              <View style={styles.cardHeader}>
                <Text style={[styles.cardDate, { color: selectedTemplate.accentColor }]}>
                  {new Date(dream.date || dream.createdAt).toLocaleDateString('tr-TR')}
                </Text>
                {dream.mood && (
                  <Text style={styles.cardMood}>{getMoodEmoji(dream.mood)}</Text>
                )}
              </View>

              <Text style={[styles.cardTitle, { color: selectedTemplate.textColor }]}>
                "{dream.title}"
              </Text>

              <Text style={[styles.cardContent, { color: selectedTemplate.textColor }]} numberOfLines={6}>
                {dream.content}
              </Text>

              {dream.themes && dream.themes.length > 0 && (
                <View style={styles.cardThemes}>
                  {dream.themes.slice(0, 3).map((theme, index) => (
                    <View key={index} style={[styles.cardTheme, { borderColor: selectedTemplate.accentColor }]}>
                      <Text style={[styles.cardThemeText, { color: selectedTemplate.accentColor }]}>
                        {theme}
                      </Text>
                    </View>
                  ))}
                </View>
              )}

              <View style={styles.cardFooter}>
                <View style={styles.logo}>
                  <Ionicons name="moon" size={16} color={selectedTemplate.accentColor} />
                  <Text style={[styles.logoText, { color: selectedTemplate.accentColor }]}>
                    DreamJournal
                  </Text>
                </View>
              </View>
            </View>
          </View>

          {/* Template Selection */}
          <View style={styles.templatesSection}>
            <Text style={styles.templatesTitle}>Şablon Seç</Text>
            <ScrollView horizontal showsHorizontalScrollIndicator={false}>
              {cardTemplates.map((template) => (
                <TouchableOpacity
                  key={template.id}
                  style={[
                    styles.templateButton,
                    selectedTemplate.id === template.id && styles.templateButtonActive,
                    !template.free && !isPremium && styles.templateButtonLocked,
                  ]}
                  onPress={() => selectTemplate(template)}
                >
                  <View style={[styles.templatePreview, { backgroundColor: getTemplateBackground(template) }]} />
                  <Text style={styles.templateName}>{template.name}</Text>
                  {!template.free && !isPremium && (
                    <View style={styles.premiumBadge}>
                      <Ionicons name="lock-closed" size={12} color="#ffd700" />
                    </View>
                  )}
                </TouchableOpacity>
              ))}
            </ScrollView>
          </View>

          {!isPremium && (
            <TouchableOpacity style={styles.premiumBanner} onPress={() => setShowPaywall(true)}>
              <Ionicons name="diamond" size={20} color="#ffd700" />
              <Text style={styles.premiumBannerText}>
                Premium'a geç, watermark'ı kaldır ve tüm şablonları kullan
              </Text>
              <Ionicons name="chevron-forward" size={20} color="#ffd700" />
            </TouchableOpacity>
          )}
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
  header: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    padding: 20,
    borderBottomWidth: 1,
    borderBottomColor: '#2d1f4e',
  },
  headerTitle: {
    fontSize: 18,
    fontWeight: 'bold',
    color: '#fff',
  },
  saveText: {
    color: '#8b7fdf',
    fontSize: 14,
  },
  content: {
    paddingBottom: 40,
  },
  cardContainer: {
    padding: 20,
    alignItems: 'center',
  },
  card: {
    width: 320,
    padding: 24,
    borderRadius: 20,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 10 },
    shadowOpacity: 0.3,
    shadowRadius: 20,
    elevation: 10,
  },
  watermark: {
    position: 'absolute',
    top: 12,
    right: 12,
    opacity: 0.3,
  },
  watermarkText: {
    color: '#fff',
    fontSize: 10,
    fontWeight: '600',
  },
  cardHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 16,
  },
  cardDate: {
    fontSize: 12,
    fontWeight: '600',
  },
  cardMood: {
    fontSize: 24,
  },
  cardTitle: {
    fontSize: 22,
    fontWeight: 'bold',
    marginBottom: 16,
    lineHeight: 28,
  },
  cardContent: {
    fontSize: 14,
    lineHeight: 22,
    marginBottom: 20,
    opacity: 0.9,
  },
  cardThemes: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
    marginBottom: 20,
  },
  cardTheme: {
    borderWidth: 1,
    borderRadius: 12,
    paddingHorizontal: 10,
    paddingVertical: 4,
  },
  cardThemeText: {
    fontSize: 11,
    fontWeight: '600',
  },
  cardFooter: {
    borderTopWidth: 1,
    borderTopColor: 'rgba(255, 255, 255, 0.2)',
    paddingTop: 12,
  },
  logo: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  logoText: {
    fontSize: 12,
    fontWeight: '600',
  },
  templatesSection: {
    paddingHorizontal: 20,
    marginBottom: 20,
  },
  templatesTitle: {
    fontSize: 16,
    fontWeight: '600',
    color: '#fff',
    marginBottom: 12,
  },
  templateButton: {
    marginRight: 12,
    alignItems: 'center',
  },
  templateButtonActive: {
    transform: [{ scale: 1.05 }],
  },
  templateButtonLocked: {
    opacity: 0.5,
  },
  templatePreview: {
    width: 60,
    height: 80,
    borderRadius: 8,
    marginBottom: 8,
    borderWidth: 2,
    borderColor: 'transparent',
  },
  templateName: {
    fontSize: 11,
    color: '#8b7fdf',
  },
  premiumBadge: {
    position: 'absolute',
    top: 4,
    right: 4,
    backgroundColor: 'rgba(0, 0, 0, 0.5)',
    padding: 4,
    borderRadius: 8,
  },
  premiumBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(107, 93, 211, 0.1)',
    marginHorizontal: 20,
    padding: 16,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: '#6b5dd3',
    gap: 8,
  },
  premiumBannerText: {
    flex: 1,
    color: '#fff',
    fontSize: 14,
  },
});