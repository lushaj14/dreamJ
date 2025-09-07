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
  TextInput,
  ScrollView,
  Platform,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { communityAPI, dreamsAPI } from '../services/api';
import { useAuth } from '../context/AuthContext';

export default function CommunityScreen() {
  const { user } = useAuth();
  const [posts, setPosts] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [selectedPost, setSelectedPost] = useState(null);
  const [modalVisible, setModalVisible] = useState(false);
  const [commentModalVisible, setCommentModalVisible] = useState(false);
  const [shareModalVisible, setShareModalVisible] = useState(false);
  const [userDreams, setUserDreams] = useState([]);
  const [selectedDreamToShare, setSelectedDreamToShare] = useState(null);
  const [comment, setComment] = useState('');
  const [page, setPage] = useState(1);
  const [hasMore, setHasMore] = useState(true);

  useEffect(() => {
    loadFeed();
  }, []);

  const loadFeed = async (isLoadMore = false) => {
    try {
      if (!isLoadMore) {
        setLoading(true);
      }
      
      const response = await communityAPI.getFeed(isLoadMore ? page + 1 : 1);
      const newPosts = response.data || [];
      
      if (isLoadMore) {
        setPosts([...posts, ...newPosts]);
        setPage(page + 1);
      } else {
        setPosts(newPosts);
        setPage(1);
      }
      
      setHasMore(newPosts.length === 20); // Assuming 20 per page
    } catch (error) {
      console.error('Error loading feed:', error);
      Alert.alert('Hata', 'Topluluk akışı yüklenemedi');
    } finally {
      setLoading(false);
    }
  };

  const onRefresh = useCallback(async () => {
    setRefreshing(true);
    await loadFeed();
    setRefreshing(false);
  }, []);

  const loadMorePosts = () => {
    if (hasMore && !loading) {
      loadFeed(true);
    }
  };

  const handleReaction = async (postId, reactionType) => {
    try {
      await communityAPI.reactToPost(postId, reactionType);
      
      // Update local state
      setPosts(posts.map(post => {
        if (post.id === postId) {
          const reactions = { ...post.reactions };
          reactions[reactionType] = (reactions[reactionType] || 0) + 1;
          return { ...post, reactions, user_reacted: reactionType };
        }
        return post;
      }));
    } catch (error) {
      console.error('Error reacting to post:', error);
      Alert.alert('Hata', 'Tepki gönderilemedi');
    }
  };

  const handleComment = async () => {
    if (!comment.trim()) {
      Alert.alert('Hata', 'Yorum boş olamaz');
      return;
    }

    try {
      await communityAPI.commentOnPost(selectedPost.id, comment);
      Alert.alert('Başarılı', 'Yorumunuz eklendi');
      setComment('');
      setCommentModalVisible(false);
      
      // Refresh the post to show new comment
      onRefresh();
    } catch (error) {
      console.error('Error commenting:', error);
      Alert.alert('Hata', 'Yorum gönderilemedi');
    }
  };

  const handleReport = (postId) => {
    Alert.alert(
      'İçeriği Bildir',
      'Bu içeriği neden bildiriyorsunuz?',
      [
        { text: 'İptal', style: 'cancel' },
        {
          text: 'Uygunsuz İçerik',
          onPress: async () => {
            try {
              await communityAPI.reportPost(postId, 'inappropriate');
              Alert.alert('Başarılı', 'İçerik bildirildi');
            } catch (error) {
              Alert.alert('Hata', 'Bildiri gönderilemedi');
            }
          },
        },
        {
          text: 'Spam',
          onPress: async () => {
            try {
              await communityAPI.reportPost(postId, 'spam');
              Alert.alert('Başarılı', 'İçerik bildirildi');
            } catch (error) {
              Alert.alert('Hata', 'Bildiri gönderilemedi');
            }
          },
        },
      ]
    );
  };

  const loadUserDreams = async () => {
    try {
      const response = await dreamsAPI.getDreams();
      setUserDreams(response.data || []);
    } catch (error) {
      console.error('Error loading user dreams:', error);
      Alert.alert('Hata', 'Rüyalarınız yüklenemedi');
    }
  };

  const handleShareDream = async () => {
    if (!selectedDreamToShare) {
      Alert.alert('Hata', 'Lütfen paylaşmak istediğiniz rüyayı seçin');
      return;
    }

    try {
      await communityAPI.shareDream(selectedDreamToShare.id, true);
      Alert.alert('Başarılı', 'Rüyanız anonim olarak paylaşıldı');
      setShareModalVisible(false);
      setSelectedDreamToShare(null);
      onRefresh();
    } catch (error) {
      console.error('Error sharing dream:', error);
      Alert.alert('Hata', 'Rüya paylaşılamadı');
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

  const renderPost = ({ item }) => {
    const reactions = item.reactions || {};
    const totalReactions = Object.values(reactions).reduce((sum, count) => sum + count, 0);
    
    return (
      <TouchableOpacity
        style={styles.postCard}
        onPress={() => {
          setSelectedPost(item);
          setModalVisible(true);
        }}
      >
        <View style={styles.postHeader}>
          <View style={styles.postMeta}>
            <Text style={styles.anonymousText}>Anonim Rüya</Text>
            <Text style={styles.postDate}>
              {new Date(item.created_at).toLocaleDateString('tr-TR')}
            </Text>
          </View>
          {item.similar_count > 0 && (
            <View style={styles.similarBadge}>
              <Ionicons name="people" size={14} color="#fff" />
              <Text style={styles.similarText}>{item.similar_count} benzer</Text>
            </View>
          )}
        </View>

        <Text style={styles.postTitle} numberOfLines={2}>
          {item.title}
        </Text>

        <Text style={styles.postContent} numberOfLines={3}>
          {item.content}
        </Text>

        {item.mood && (
          <View style={styles.moodContainer}>
            <Text style={styles.moodEmoji}>{getMoodEmoji(item.mood)}</Text>
            <Text style={styles.moodLabel}>{item.mood}</Text>
          </View>
        )}

        {item.themes && item.themes.length > 0 && (
          <View style={styles.themesContainer}>
            {item.themes.slice(0, 3).map((theme, index) => (
              <View key={index} style={styles.themeTag}>
                <Text style={styles.themeText}>{theme}</Text>
              </View>
            ))}
          </View>
        )}

        <View style={styles.postFooter}>
          <View style={styles.reactions}>
            <TouchableOpacity
              style={styles.reactionButton}
              onPress={() => handleReaction(item.id, 'like')}
            >
              <Ionicons
                name={item.user_reacted === 'like' ? "heart" : "heart-outline"}
                size={20}
                color={item.user_reacted === 'like' ? "#ff4444" : "#8b7fdf"}
              />
              <Text style={styles.reactionCount}>{reactions.like || 0}</Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.reactionButton}
              onPress={() => handleReaction(item.id, 'relate')}
            >
              <Ionicons
                name="sync"
                size={20}
                color={item.user_reacted === 'relate' ? "#4caf50" : "#8b7fdf"}
              />
              <Text style={styles.reactionCount}>{reactions.relate || 0}</Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.reactionButton}
              onPress={() => {
                setSelectedPost(item);
                setCommentModalVisible(true);
              }}
            >
              <Ionicons name="chatbubble-outline" size={20} color="#8b7fdf" />
              <Text style={styles.reactionCount}>{item.comments_count || 0}</Text>
            </TouchableOpacity>
          </View>

          <TouchableOpacity onPress={() => handleReport(item.id)}>
            <Ionicons name="flag-outline" size={20} color="#6b6b6b" />
          </TouchableOpacity>
        </View>
      </TouchableOpacity>
    );
  };

  const renderPostModal = () => {
    if (!selectedPost) return null;

    const reactions = selectedPost.reactions || {};
    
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
            <View style={{ width: 28 }} />
          </View>

          <ScrollView style={styles.modalContent}>
            <View style={styles.detailHeader}>
              <Text style={styles.detailAnonymous}>Anonim Paylaşım</Text>
              <Text style={styles.detailDate}>
                {new Date(selectedPost.created_at).toLocaleDateString('tr-TR')}
              </Text>
            </View>

            <Text style={styles.detailTitle}>{selectedPost.title}</Text>

            {selectedPost.mood && (
              <View style={styles.detailMood}>
                <Text style={styles.detailMoodEmoji}>{getMoodEmoji(selectedPost.mood)}</Text>
                <Text style={styles.detailMoodText}>{selectedPost.mood}</Text>
              </View>
            )}

            <Text style={styles.detailContent}>{selectedPost.content}</Text>

            {selectedPost.themes && selectedPost.themes.length > 0 && (
              <View style={styles.detailThemes}>
                <Text style={styles.detailLabel}>Temalar:</Text>
                <View style={styles.detailThemesList}>
                  {selectedPost.themes.map((theme, index) => (
                    <View key={index} style={styles.detailThemeTag}>
                      <Text style={styles.detailThemeText}>{theme}</Text>
                    </View>
                  ))}
                </View>
              </View>
            )}

            {selectedPost.similar_count > 0 && (
              <View style={styles.similarSection}>
                <Ionicons name="people" size={20} color="#8b7fdf" />
                <Text style={styles.similarDetailText}>
                  {selectedPost.similar_count} kişi benzer rüya gördü
                </Text>
              </View>
            )}

            <View style={styles.detailReactions}>
              <TouchableOpacity
                style={styles.detailReactionButton}
                onPress={() => handleReaction(selectedPost.id, 'like')}
              >
                <Ionicons
                  name={selectedPost.user_reacted === 'like' ? "heart" : "heart-outline"}
                  size={24}
                  color={selectedPost.user_reacted === 'like' ? "#ff4444" : "#8b7fdf"}
                />
                <Text style={styles.detailReactionCount}>{reactions.like || 0}</Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.detailReactionButton}
                onPress={() => handleReaction(selectedPost.id, 'relate')}
              >
                <Ionicons
                  name="sync"
                  size={24}
                  color={selectedPost.user_reacted === 'relate' ? "#4caf50" : "#8b7fdf"}
                />
                <Text style={styles.detailReactionCount}>{reactions.relate || 0}</Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.detailReactionButton}
                onPress={() => {
                  setModalVisible(false);
                  setCommentModalVisible(true);
                }}
              >
                <Ionicons name="chatbubble-outline" size={24} color="#8b7fdf" />
                <Text style={styles.detailReactionCount}>{selectedPost.comments_count || 0}</Text>
              </TouchableOpacity>
            </View>

            {selectedPost.comments && selectedPost.comments.length > 0 && (
              <View style={styles.commentsSection}>
                <Text style={styles.detailLabel}>Yorumlar:</Text>
                {selectedPost.comments.map((comment, index) => (
                  <View key={index} style={styles.commentItem}>
                    <Text style={styles.commentAuthor}>Anonim</Text>
                    <Text style={styles.commentText}>{comment.text}</Text>
                    <Text style={styles.commentDate}>
                      {new Date(comment.created_at).toLocaleDateString('tr-TR')}
                    </Text>
                  </View>
                ))}
              </View>
            )}
          </ScrollView>
        </SafeAreaView>
      </Modal>
    );
  };

  const renderCommentModal = () => (
    <Modal
      animationType="slide"
      transparent={true}
      visible={commentModalVisible}
      onRequestClose={() => setCommentModalVisible(false)}
    >
      <View style={styles.commentModalContainer}>
        <View style={styles.commentModalContent}>
          <View style={styles.commentModalHeader}>
            <Text style={styles.commentModalTitle}>Yorum Ekle</Text>
            <TouchableOpacity onPress={() => setCommentModalVisible(false)}>
              <Ionicons name="close" size={24} color="#fff" />
            </TouchableOpacity>
          </View>

          <TextInput
            style={styles.commentInput}
            placeholder="Yorumunuzu yazın..."
            placeholderTextColor="#6b6b6b"
            value={comment}
            onChangeText={setComment}
            multiline
            numberOfLines={4}
            textAlignVertical="top"
          />

          <TouchableOpacity style={styles.commentSubmitButton} onPress={handleComment}>
            <Text style={styles.commentSubmitText}>Gönder</Text>
          </TouchableOpacity>
        </View>
      </View>
    </Modal>
  );

  const renderShareModal = () => (
    <Modal
      animationType="slide"
      transparent={false}
      visible={shareModalVisible}
      onRequestClose={() => setShareModalVisible(false)}
    >
      <SafeAreaView style={styles.modalContainer}>
        <View style={styles.modalHeader}>
          <TouchableOpacity onPress={() => setShareModalVisible(false)}>
            <Ionicons name="close" size={28} color="#fff" />
          </TouchableOpacity>
          <Text style={styles.modalTitle}>Rüya Paylaş</Text>
          <TouchableOpacity onPress={handleShareDream}>
            <Text style={styles.shareButtonText}>Paylaş</Text>
          </TouchableOpacity>
        </View>

        <ScrollView style={styles.modalContent}>
          <Text style={styles.shareInfo}>
            Rüyanız anonim olarak paylaşılacak. Kimliğiniz gizli kalacak.
          </Text>

          {userDreams.map((dream) => (
            <TouchableOpacity
              key={dream.id}
              style={[
                styles.dreamSelectCard,
                selectedDreamToShare?.id === dream.id && styles.dreamSelectCardActive,
              ]}
              onPress={() => setSelectedDreamToShare(dream)}
            >
              <Text style={styles.dreamSelectTitle}>{dream.title}</Text>
              <Text style={styles.dreamSelectDate}>
                {new Date(dream.date || dream.createdAt).toLocaleDateString('tr-TR')}
              </Text>
              {selectedDreamToShare?.id === dream.id && (
                <Ionicons
                  name="checkmark-circle"
                  size={24}
                  color="#4caf50"
                  style={styles.dreamSelectCheck}
                />
              )}
            </TouchableOpacity>
          ))}
        </ScrollView>
      </SafeAreaView>
    </Modal>
  );

  if (loading && posts.length === 0) {
    return (
      <SafeAreaView style={styles.container}>
        <View style={styles.loadingContainer}>
          <ActivityIndicator size="large" color="#6b5dd3" />
          <Text style={styles.loadingText}>Topluluk yükleniyor...</Text>
        </View>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={styles.container}>
      <View style={styles.header}>
        <Text style={styles.title}>Rüya Topluluğu</Text>
        <Text style={styles.subtitle}>Anonim paylaşımlar ve deneyimler</Text>
      </View>

      <TouchableOpacity
        style={styles.shareButton}
        onPress={() => {
          loadUserDreams();
          setShareModalVisible(true);
        }}
      >
        <Ionicons name="add-circle" size={24} color="#fff" />
        <Text style={styles.shareButtonLabel}>Rüya Paylaş</Text>
      </TouchableOpacity>

      <FlatList
        data={posts}
        renderItem={renderPost}
        keyExtractor={(item) => item.id?.toString()}
        contentContainerStyle={styles.listContent}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={onRefresh}
            tintColor="#6b5dd3"
          />
        }
        onEndReached={loadMorePosts}
        onEndReachedThreshold={0.5}
        ListEmptyComponent={
          <View style={styles.emptyContainer}>
            <Ionicons name="people-outline" size={64} color="#6b6b6b" />
            <Text style={styles.emptyText}>Henüz paylaşım yok</Text>
            <Text style={styles.emptySubtext}>
              İlk paylaşan siz olun! Rüyanızı anonim olarak paylaşın.
            </Text>
          </View>
        }
        ListFooterComponent={
          loading && posts.length > 0 ? (
            <ActivityIndicator size="small" color="#6b5dd3" style={{ padding: 20 }} />
          ) : null
        }
      />

      {renderPostModal()}
      {renderCommentModal()}
      {renderShareModal()}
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
  shareButton: {
    flexDirection: 'row',
    backgroundColor: '#6b5dd3',
    borderRadius: 16,
    padding: 12,
    marginHorizontal: 20,
    marginBottom: 16,
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  shareButtonLabel: {
    color: '#fff',
    fontSize: 16,
    fontWeight: '600',
  },
  listContent: {
    paddingHorizontal: 20,
    paddingBottom: 20,
  },
  postCard: {
    backgroundColor: '#1a0f2e',
    borderRadius: 16,
    padding: 16,
    marginBottom: 16,
    borderWidth: 1,
    borderColor: '#2d1f4e',
  },
  postHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 12,
  },
  postMeta: {
    flex: 1,
  },
  anonymousText: {
    color: '#8b7fdf',
    fontSize: 12,
    fontWeight: '600',
  },
  postDate: {
    color: '#6b6b6b',
    fontSize: 11,
    marginTop: 2,
  },
  similarBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#2d1f4e',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 12,
    gap: 4,
  },
  similarText: {
    color: '#fff',
    fontSize: 11,
  },
  postTitle: {
    fontSize: 16,
    fontWeight: '600',
    color: '#fff',
    marginBottom: 8,
  },
  postContent: {
    fontSize: 14,
    color: '#b0a5ff',
    lineHeight: 20,
    marginBottom: 12,
  },
  moodContainer: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    marginBottom: 12,
  },
  moodEmoji: {
    fontSize: 20,
  },
  moodLabel: {
    color: '#8b7fdf',
    fontSize: 14,
  },
  themesContainer: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
    marginBottom: 12,
  },
  themeTag: {
    backgroundColor: '#2d1f4e',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 8,
  },
  themeText: {
    color: '#8b7fdf',
    fontSize: 12,
  },
  postFooter: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  reactions: {
    flexDirection: 'row',
    gap: 16,
  },
  reactionButton: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  reactionCount: {
    color: '#8b7fdf',
    fontSize: 12,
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
  modalContent: {
    flex: 1,
    padding: 20,
  },
  detailHeader: {
    marginBottom: 16,
  },
  detailAnonymous: {
    color: '#8b7fdf',
    fontSize: 14,
    fontWeight: '600',
  },
  detailDate: {
    color: '#6b6b6b',
    fontSize: 12,
    marginTop: 4,
  },
  detailTitle: {
    fontSize: 24,
    fontWeight: 'bold',
    color: '#fff',
    marginBottom: 16,
  },
  detailMood: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    marginBottom: 16,
  },
  detailMoodEmoji: {
    fontSize: 32,
  },
  detailMoodText: {
    color: '#8b7fdf',
    fontSize: 18,
  },
  detailContent: {
    fontSize: 16,
    color: '#fff',
    lineHeight: 24,
    marginBottom: 24,
  },
  detailThemes: {
    marginBottom: 24,
  },
  detailLabel: {
    fontSize: 14,
    color: '#8b7fdf',
    marginBottom: 8,
    fontWeight: '600',
  },
  detailThemesList: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
  },
  detailThemeTag: {
    backgroundColor: '#2d1f4e',
    paddingHorizontal: 16,
    paddingVertical: 8,
    borderRadius: 12,
  },
  detailThemeText: {
    color: '#8b7fdf',
    fontSize: 14,
  },
  similarSection: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#1a0f2e',
    borderRadius: 12,
    padding: 16,
    marginBottom: 24,
    gap: 12,
    borderWidth: 1,
    borderColor: '#2d1f4e',
  },
  similarDetailText: {
    color: '#fff',
    fontSize: 16,
  },
  detailReactions: {
    flexDirection: 'row',
    justifyContent: 'space-around',
    backgroundColor: '#1a0f2e',
    borderRadius: 12,
    padding: 16,
    marginBottom: 24,
    borderWidth: 1,
    borderColor: '#2d1f4e',
  },
  detailReactionButton: {
    alignItems: 'center',
    gap: 4,
  },
  detailReactionCount: {
    color: '#8b7fdf',
    fontSize: 14,
  },
  commentsSection: {
    marginBottom: 24,
  },
  commentItem: {
    backgroundColor: '#1a0f2e',
    borderRadius: 12,
    padding: 12,
    marginBottom: 8,
    borderWidth: 1,
    borderColor: '#2d1f4e',
  },
  commentAuthor: {
    color: '#8b7fdf',
    fontSize: 12,
    fontWeight: '600',
    marginBottom: 4,
  },
  commentText: {
    color: '#fff',
    fontSize: 14,
    lineHeight: 20,
    marginBottom: 4,
  },
  commentDate: {
    color: '#6b6b6b',
    fontSize: 11,
  },
  commentModalContainer: {
    flex: 1,
    justifyContent: 'flex-end',
    backgroundColor: 'rgba(0, 0, 0, 0.5)',
  },
  commentModalContent: {
    backgroundColor: '#1a0f2e',
    borderTopLeftRadius: 20,
    borderTopRightRadius: 20,
    padding: 20,
    paddingBottom: 40,
  },
  commentModalHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 20,
  },
  commentModalTitle: {
    fontSize: 18,
    fontWeight: 'bold',
    color: '#fff',
  },
  commentInput: {
    backgroundColor: '#0a0118',
    borderRadius: 12,
    padding: 16,
    color: '#fff',
    fontSize: 16,
    minHeight: 100,
    marginBottom: 20,
    borderWidth: 1,
    borderColor: '#2d1f4e',
  },
  commentSubmitButton: {
    backgroundColor: '#6b5dd3',
    borderRadius: 12,
    padding: 16,
    alignItems: 'center',
  },
  commentSubmitText: {
    color: '#fff',
    fontSize: 16,
    fontWeight: '600',
  },
  shareButtonText: {
    color: '#6b5dd3',
    fontSize: 16,
    fontWeight: '600',
  },
  shareInfo: {
    color: '#8b7fdf',
    fontSize: 14,
    marginBottom: 20,
    textAlign: 'center',
  },
  dreamSelectCard: {
    backgroundColor: '#1a0f2e',
    borderRadius: 12,
    padding: 16,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: '#2d1f4e',
  },
  dreamSelectCardActive: {
    borderColor: '#6b5dd3',
    backgroundColor: '#2a1f4e',
  },
  dreamSelectTitle: {
    color: '#fff',
    fontSize: 16,
    fontWeight: '600',
    marginBottom: 4,
  },
  dreamSelectDate: {
    color: '#8b7fdf',
    fontSize: 12,
  },
  dreamSelectCheck: {
    position: 'absolute',
    top: 16,
    right: 16,
  },
});