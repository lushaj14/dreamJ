import React, { useState, useEffect, useCallback } from 'react';
import {
  StyleSheet,
  Text,
  View,
  SafeAreaView,
  FlatList,
  TouchableOpacity,
  RefreshControl,
  Alert,
  ActivityIndicator,
  Modal,
  ScrollView,
  TextInput,
  Platform,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { dreamsAPI, offlineStorage } from '../services/api';
import { useAuth } from '../context/AuthContext';
import { usePremium } from '../context/PremiumContext';
import { useAds } from '../context/AdContext';
import AdBanner from '../components/AdBanner';
import ShareCard from '../components/ShareCard';
import PaywallModal from '../components/PaywallModal';

export default function DreamsScreen() {
  const { user } = useAuth();
  const { isPremium, showInterstitialAd } = useAds();
  const [dreams, setDreams] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [selectedDream, setSelectedDream] = useState(null);
  const [modalVisible, setModalVisible] = useState(false);
  const [searchQuery, setSearchQuery] = useState('');
  const [filteredDreams, setFilteredDreams] = useState([]);
  const [shareCardVisible, setShareCardVisible] = useState(false);
  const [paywallVisible, setPaywallVisible] = useState(false);
  const [selectedShareDream, setSelectedShareDream] = useState(null);
  const [viewCount, setViewCount] = useState(0);

  // Load dreams on mount
  useEffect(() => {
    loadDreams();
    syncOfflineDreams();
  }, []);

  // Filter dreams based on search
  useEffect(() => {
    if (searchQuery) {
      const filtered = dreams.filter(dream =>
        dream.title.toLowerCase().includes(searchQuery.toLowerCase()) ||
        dream.content.toLowerCase().includes(searchQuery.toLowerCase()) ||
        dream.tags?.some(tag => tag.toLowerCase().includes(searchQuery.toLowerCase()))
      );
      setFilteredDreams(filtered);
    } else {
      setFilteredDreams(dreams);
    }
  }, [searchQuery, dreams]);

  const loadDreams = async () => {
    try {
      setLoading(true);
      
      // Try to load from API
      try {
        const response = await dreamsAPI.getDreams();
        const apiDreams = response.data || [];
        
        // Also get local dreams
        const localDreams = await offlineStorage.getLocalDreams();
        
        // Combine and sort by date
        const allDreams = [...apiDreams, ...localDreams].sort(
          (a, b) => new Date(b.date || b.createdAt) - new Date(a.date || a.createdAt)
        );
        
        setDreams(allDreams);
      } catch (apiError) {
        console.log('API error, loading local dreams:', apiError);
        // If API fails, just load local dreams
        const localDreams = await offlineStorage.getLocalDreams();
        setDreams(localDreams);
      }
    } catch (error) {
      console.error('Error loading dreams:', error);
      Alert.alert('Hata', 'Rüyalar yüklenemedi');
    } finally {
      setLoading(false);
    }
  };

  const syncOfflineDreams = async () => {
    try {
      await offlineStorage.syncDreams();
    } catch (error) {
      console.log('Sync error:', error);
    }
  };

  const onRefresh = useCallback(async () => {
    setRefreshing(true);
    await loadDreams();
    await syncOfflineDreams();
    setRefreshing(false);
  }, []);

  const deleteDream = async (dreamId) => {
    Alert.alert(
      'Rüyayı Sil',
      'Bu rüyayı silmek istediğinize emin misiniz?',
      [
        { text: 'İptal', style: 'cancel' },
        {
          text: 'Sil',
          style: 'destructive',
          onPress: async () => {
            try {
              if (typeof dreamId === 'string' && !dreamId.startsWith('local_')) {
                await dreamsAPI.deleteDream(dreamId);
              }
              
              // Remove from local state
              setDreams(dreams.filter(d => d.id !== dreamId));
              setModalVisible(false);
              setSelectedDream(null);
              
              Alert.alert('Başarılı', 'Rüya silindi');
            } catch (error) {
              console.error('Delete error:', error);
              Alert.alert('Hata', 'Rüya silinemedi');
            }
          },
        },
      ]
    );
  };

  const requestAnalysis = async (dreamId) => {
    try {
      await dreamsAPI.analyzeDream(dreamId);
      Alert.alert('Başarılı', 'Analiz başlatıldı. Sonuçlar hazır olduğunda bildirim alacaksınız.');
    } catch (error) {
      console.error('Analysis error:', error);
      Alert.alert('Hata', 'Analiz başlatılamadı');
    }
  };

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

  const getDreamTypeIcon = (type) => {
    const types = {
      normal: '🌙',
      lucid: '✨',
      nightmare: '😱',
      recurring: '🔄',
      prophetic: '🔮',
      daydream: '☀️',
    };
    return types[type] || '💭';
  };

  const renderDreamItem = ({ item }) => {
    const date = new Date(item.date || item.createdAt);
    const isLocal = typeof item.id === 'string' && item.id.startsWith('local_');
    
    return (
      <TouchableOpacity
        style={styles.dreamCard}
        onPress={async () => {
          setSelectedDream(item);
          setModalVisible(true);
          
          // Show interstitial ad every 5 dream views for free users
          const newCount = viewCount + 1;
          setViewCount(newCount);
          
          if (!isPremium && newCount % 5 === 0) {
            await showInterstitialAd();
          }
        }}
      >
        <View style={styles.dreamHeader}>
          <View style={styles.dreamIcons}>
            <Text style={styles.dreamTypeIcon}>{getDreamTypeIcon(item.dream_type)}</Text>
            <Text style={styles.moodEmoji}>{getMoodEmoji(item.mood)}</Text>
          </View>
          <Text style={styles.dreamDate}>
            {date.toLocaleDateString('tr-TR')}
          </Text>
        </View>
        
        <Text style={styles.dreamTitle} numberOfLines={1}>
          {item.title}
        </Text>
        
        <Text style={styles.dreamContent} numberOfLines={2}>
          {item.content}
        </Text>
        
        {item.tags && item.tags.length > 0 && (
          <View style={styles.tagsContainer}>
            {item.tags.slice(0, 3).map((tag, index) => (
              <View key={index} style={styles.tag}>
                <Text style={styles.tagText}>#{tag}</Text>
              </View>
            ))}
          </View>
        )}
        
        <View style={styles.dreamFooter}>
          <View style={styles.qualityContainer}>
            {[...Array(5)].map((_, i) => (
              <Ionicons
                key={i}
                name={i < item.sleep_quality ? "star" : "star-outline"}
                size={12}
                color={i < item.sleep_quality ? "#ffd700" : "#6b6b6b"}
              />
            ))}
          </View>
          
          {isLocal && (
            <View style={styles.syncBadge}>
              <Ionicons name="cloud-offline" size={16} color="#ff9800" />
              <Text style={styles.syncText}>Senkronize edilmedi</Text>
            </View>
          )}
          
          {item.has_analysis && (
            <View style={styles.analysisBadge}>
              <Ionicons name="analytics" size={16} color="#4caf50" />
            </View>
          )}
        </View>
      </TouchableOpacity>
    );
  };

  const renderDreamModal = () => {
    if (!selectedDream) return null;
    
    const date = new Date(selectedDream.date || selectedDream.createdAt);
    const isLocal = typeof selectedDream.id === 'string' && selectedDream.id.startsWith('local_');
    
    return (
      <Modal
        animationType="slide"
        transparent={false}
        visible={modalVisible}
        onRequestClose={() => setModalVisible(false)}
      >
        <SafeAreaView style={styles.modalContainer}>
          <View style={styles.modalHeader}>
            <TouchableOpacity onPress={() => setModalVisible(false)}>
              <Ionicons name="close" size={28} color="#fff" />
            </TouchableOpacity>
            
            <Text style={styles.modalTitle}>Rüya Detayı</Text>
            
            <View style={styles.modalActions}>
              <TouchableOpacity 
                onPress={() => {
                  setSelectedShareDream(selectedDream);
                  setShareCardVisible(true);
                  setModalVisible(false);
                }}
                style={styles.modalActionButton}
              >
                <Ionicons name="share-social" size={24} color="#8b7fdf" />
              </TouchableOpacity>
              
              <TouchableOpacity 
                onPress={() => deleteDream(selectedDream.id)}
                style={styles.modalActionButton}
              >
                <Ionicons name="trash" size={24} color="#ff4444" />
              </TouchableOpacity>
            </View>
          </View>
          
          <ScrollView style={styles.modalContent}>
            <View style={styles.detailHeader}>
              <Text style={styles.detailTypeIcon}>
                {getDreamTypeIcon(selectedDream.dream_type)}
              </Text>
              <Text style={styles.detailMoodEmoji}>
                {getMoodEmoji(selectedDream.mood)}
              </Text>
              <Text style={styles.detailDate}>
                {date.toLocaleDateString('tr-TR')} {date.toLocaleTimeString('tr-TR', { hour: '2-digit', minute: '2-digit' })}
              </Text>
            </View>
            
            <Text style={styles.detailTitle}>{selectedDream.title}</Text>
            
            <View style={styles.detailQuality}>
              <Text style={styles.detailLabel}>Uyku Kalitesi:</Text>
              <View style={styles.qualityStars}>
                {[...Array(5)].map((_, i) => (
                  <Ionicons
                    key={i}
                    name={i < selectedDream.sleep_quality ? "star" : "star-outline"}
                    size={20}
                    color={i < selectedDream.sleep_quality ? "#ffd700" : "#6b6b6b"}
                  />
                ))}
              </View>
            </View>
            
            <View style={styles.detailSection}>
              <Text style={styles.detailLabel}>İçerik:</Text>
              <Text style={styles.detailContent}>{selectedDream.content}</Text>
            </View>
            
            {selectedDream.tags && selectedDream.tags.length > 0 && (
              <View style={styles.detailSection}>
                <Text style={styles.detailLabel}>Etiketler:</Text>
                <View style={styles.detailTags}>
                  {selectedDream.tags.map((tag, index) => (
                    <View key={index} style={styles.detailTag}>
                      <Text style={styles.detailTagText}>#{tag}</Text>
                    </View>
                  ))}
                </View>
              </View>
            )}
            
            {selectedDream.analysis && (
              <View style={styles.detailSection}>
                <Text style={styles.detailLabel}>AI Analizi:</Text>
                <View style={styles.analysisContent}>
                  <Text style={styles.analysisSummary}>{selectedDream.analysis.summary}</Text>
                  
                  {selectedDream.analysis.themes && (
                    <View style={styles.analysisItem}>
                      <Text style={styles.analysisItemLabel}>Temalar:</Text>
                      <Text style={styles.analysisItemText}>
                        {selectedDream.analysis.themes.join(', ')}
                      </Text>
                    </View>
                  )}
                  
                  {selectedDream.analysis.emotions && (
                    <View style={styles.analysisItem}>
                      <Text style={styles.analysisItemLabel}>Duygular:</Text>
                      <Text style={styles.analysisItemText}>
                        {selectedDream.analysis.emotions.join(', ')}
                      </Text>
                    </View>
                  )}
                  
                  {selectedDream.analysis.symbols && (
                    <View style={styles.analysisItem}>
                      <Text style={styles.analysisItemLabel}>Semboller:</Text>
                      <Text style={styles.analysisItemText}>
                        {selectedDream.analysis.symbols.join(', ')}
                      </Text>
                    </View>
                  )}
                </View>
              </View>
            )}
            
            {!isLocal && !selectedDream.has_analysis && (
              <TouchableOpacity
                style={styles.analyzeButton}
                onPress={() => requestAnalysis(selectedDream.id)}
              >
                <Ionicons name="analytics" size={20} color="#fff" />
                <Text style={styles.analyzeButtonText}>AI Analizi Başlat</Text>
              </TouchableOpacity>
            )}
          </ScrollView>
        </SafeAreaView>
      </Modal>
    );
  };

  if (loading) {
    return (
      <SafeAreaView style={styles.container}>
        <View style={styles.loadingContainer}>
          <ActivityIndicator size="large" color="#6b5dd3" />
          <Text style={styles.loadingText}>Rüyalar yükleniyor...</Text>
        </View>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={styles.container}>
      <View style={styles.header}>
        <Text style={styles.title}>Rüya Günlüğüm</Text>
        <Text style={styles.subtitle}>{dreams.length} rüya kaydedildi</Text>
      </View>
      
      <View style={styles.searchContainer}>
        <Ionicons name="search" size={20} color="#8b7fdf" style={styles.searchIcon} />
        <TextInput
          style={styles.searchInput}
          placeholder="Rüya ara..."
          placeholderTextColor="#6b6b6b"
          value={searchQuery}
          onChangeText={setSearchQuery}
        />
      </View>
      
      <FlatList
        data={filteredDreams}
        renderItem={renderDreamItem}
        keyExtractor={(item) => item.id?.toString()}
        contentContainerStyle={styles.listContent}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={onRefresh}
            tintColor="#6b5dd3"
          />
        }
        ListEmptyComponent={
          <View style={styles.emptyContainer}>
            <Ionicons name="moon-outline" size={64} color="#6b6b6b" />
            <Text style={styles.emptyText}>
              {searchQuery ? 'Arama sonucu bulunamadı' : 'Henüz rüya kaydedilmedi'}
            </Text>
            <Text style={styles.emptySubtext}>
              {searchQuery ? 'Farklı kelimelerle aramayı deneyin' : 'İlk rüyanızı kaydetmek için Kaydet sekmesine gidin'}
            </Text>
          </View>
        }
      />
      
      {renderDreamModal()}
      
      <AdBanner position="bottom" />
      
      <ShareCard 
        dream={selectedShareDream}
        visible={shareCardVisible}
        onClose={() => {
          setShareCardVisible(false);
          setSelectedShareDream(null);
        }}
      />
      
      <PaywallModal
        visible={paywallVisible}
        onClose={() => setPaywallVisible(false)}
        feature="dreams"
      />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#0a0118',
  },
  loadingContainer: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
  loadingText: {
    color: '#8b7fdf',
    marginTop: 16,
    fontSize: 16,
  },
  header: {
    alignItems: 'center',
    paddingTop: Platform.OS === 'ios' ? 10 : 20,
    paddingBottom: 20,
    paddingHorizontal: 20,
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
  },
  searchContainer: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#1a0f2e',
    borderRadius: 12,
    marginHorizontal: 20,
    marginBottom: 16,
    paddingHorizontal: 16,
    borderWidth: 1,
    borderColor: '#2d1f4e',
  },
  searchIcon: {
    marginRight: 8,
  },
  searchInput: {
    flex: 1,
    color: '#fff',
    fontSize: 16,
    paddingVertical: 12,
  },
  listContent: {
    paddingHorizontal: 20,
    paddingBottom: 20,
  },
  dreamCard: {
    backgroundColor: '#1a0f2e',
    borderRadius: 16,
    padding: 16,
    marginBottom: 16,
    borderWidth: 1,
    borderColor: '#2d1f4e',
  },
  dreamHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 12,
  },
  dreamIcons: {
    flexDirection: 'row',
    gap: 8,
  },
  dreamTypeIcon: {
    fontSize: 20,
  },
  moodEmoji: {
    fontSize: 20,
  },
  dreamDate: {
    color: '#8b7fdf',
    fontSize: 14,
  },
  dreamTitle: {
    fontSize: 18,
    fontWeight: '600',
    color: '#fff',
    marginBottom: 8,
  },
  dreamContent: {
    fontSize: 14,
    color: '#b0a5ff',
    lineHeight: 20,
    marginBottom: 12,
  },
  tagsContainer: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
    marginBottom: 12,
  },
  tag: {
    backgroundColor: '#2d1f4e',
    paddingHorizontal: 12,
    paddingVertical: 4,
    borderRadius: 12,
  },
  tagText: {
    color: '#8b7fdf',
    fontSize: 12,
  },
  dreamFooter: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  qualityContainer: {
    flexDirection: 'row',
    gap: 2,
  },
  syncBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  syncText: {
    color: '#ff9800',
    fontSize: 12,
  },
  analysisBadge: {
    backgroundColor: '#1b5e20',
    padding: 4,
    borderRadius: 8,
  },
  emptyContainer: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    paddingVertical: 60,
  },
  emptyText: {
    color: '#fff',
    fontSize: 18,
    marginTop: 16,
    fontWeight: '600',
  },
  emptySubtext: {
    color: '#8b7fdf',
    fontSize: 14,
    marginTop: 8,
    textAlign: 'center',
    paddingHorizontal: 40,
  },
  modalContainer: {
    flex: 1,
    backgroundColor: '#0a0118',
  },
  modalHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    padding: 20,
    borderBottomWidth: 1,
    borderBottomColor: '#2d1f4e',
  },
  modalTitle: {
    fontSize: 20,
    fontWeight: 'bold',
    color: '#fff',
  },
  modalActions: {
    flexDirection: 'row',
    gap: 12,
  },
  modalActionButton: {
    padding: 4,
  },
  modalContent: {
    flex: 1,
    padding: 20,
  },
  detailHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    marginBottom: 20,
  },
  detailTypeIcon: {
    fontSize: 32,
  },
  detailMoodEmoji: {
    fontSize: 32,
  },
  detailDate: {
    color: '#8b7fdf',
    fontSize: 14,
    flex: 1,
    textAlign: 'right',
  },
  detailTitle: {
    fontSize: 24,
    fontWeight: 'bold',
    color: '#fff',
    marginBottom: 20,
  },
  detailQuality: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 20,
    gap: 12,
  },
  qualityStars: {
    flexDirection: 'row',
    gap: 4,
  },
  detailSection: {
    marginBottom: 24,
  },
  detailLabel: {
    fontSize: 14,
    color: '#8b7fdf',
    marginBottom: 8,
    fontWeight: '600',
  },
  detailContent: {
    fontSize: 16,
    color: '#fff',
    lineHeight: 24,
  },
  detailTags: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
  },
  detailTag: {
    backgroundColor: '#2d1f4e',
    paddingHorizontal: 16,
    paddingVertical: 8,
    borderRadius: 16,
  },
  detailTagText: {
    color: '#8b7fdf',
    fontSize: 14,
  },
  analysisContent: {
    backgroundColor: '#1a0f2e',
    borderRadius: 12,
    padding: 16,
    borderWidth: 1,
    borderColor: '#2d1f4e',
  },
  analysisSummary: {
    fontSize: 16,
    color: '#fff',
    lineHeight: 24,
    marginBottom: 16,
  },
  analysisItem: {
    marginBottom: 12,
  },
  analysisItemLabel: {
    fontSize: 14,
    color: '#8b7fdf',
    marginBottom: 4,
    fontWeight: '600',
  },
  analysisItemText: {
    fontSize: 14,
    color: '#b0a5ff',
    lineHeight: 20,
  },
  analyzeButton: {
    flexDirection: 'row',
    backgroundColor: '#6b5dd3',
    borderRadius: 16,
    padding: 16,
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    marginTop: 20,
  },
  analyzeButtonText: {
    color: '#fff',
    fontSize: 16,
    fontWeight: '600',
  },
});