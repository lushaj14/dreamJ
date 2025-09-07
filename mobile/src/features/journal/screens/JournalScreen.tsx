import React, { useState } from 'react';
import {
  View,
  Text,
  FlatList,
  StyleSheet,
  RefreshControl,
  TextInput,
  TouchableOpacity,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { FormattedMessage } from 'react-intl';

import { Colors, Typography, Spacing, BorderRadius } from '@/styles';
import { useTheme } from '@/hooks/useTheme';
import { LoadingSpinner } from '@/components/LoadingSpinner';
import { EmptyState } from '@/components/EmptyState';
import { useDreamsList } from '../api/queries';
import { useJournalStore } from '../store/slice';
import { DreamCard } from '../components/DreamCard';
import { Dream } from '@/api/schemas';

export function JournalScreen() {
  const { colors } = useTheme();
  const { filters, searchText, setSearchText } = useJournalStore();
  const [refreshing, setRefreshing] = useState(false);

  const {
    data: dreamsData,
    isLoading,
    isError,
    refetch,
  } = useDreamsList(filters);

  const dreams = dreamsData?.dreams || [];
  const hasMore = dreamsData?.pagination.hasMore || false;

  const onRefresh = async () => {
    setRefreshing(true);
    await refetch();
    setRefreshing(false);
  };

  const renderDream = ({ item }: { item: Dream }) => (
    <DreamCard dream={item} />
  );

  const renderHeader = () => (
    <View style={styles.header}>
      <Text style={[styles.title, { color: colors.text }]}>
        <FormattedMessage id="journal.title" />
      </Text>
      
      {/* Search Bar */}
      <View style={[styles.searchContainer, { backgroundColor: colors.surface }]}>
        <Ionicons 
          name="search" 
          size={20} 
          color={colors.textTertiary}
          style={styles.searchIcon}
        />
        <TextInput
          style={[styles.searchInput, { color: colors.text }]}
          placeholder="Rüyalarınızda ara..."
          placeholderTextColor={colors.textTertiary}
          value={searchText}
          onChangeText={setSearchText}
          returnKeyType="search"
          testID="search-input"
        />
        {searchText.length > 0 && (
          <TouchableOpacity
            onPress={() => setSearchText('')}
            style={styles.clearButton}
            testID="clear-search"
          >
            <Ionicons name="close-circle" size={20} color={colors.textTertiary} />
          </TouchableOpacity>
        )}
      </View>
    </View>
  );

  const renderEmpty = () => (
    <EmptyState
      title="Henüz rüya yok"
      message="İlk rüyanı kaydetmeye hazır mısın?"
      iconName="moon-outline"
      actionLabel="Rüya Kaydet"
      onAction={() => {
        // Navigate to home tab
        // This would typically use navigation.navigate('index')
      }}
    />
  );

  const renderFooter = () => {
    if (!hasMore) return null;
    
    return (
      <View style={styles.footer}>
        <LoadingSpinner size="small" />
      </View>
    );
  };

  if (isLoading && dreams.length === 0) {
    return (
      <SafeAreaView style={[styles.container, { backgroundColor: colors.background }]}>
        <LoadingSpinner message="Rüyalar yükleniyor..." fullScreen />
      </SafeAreaView>
    );
  }

  if (isError) {
    return (
      <SafeAreaView style={[styles.container, { backgroundColor: colors.background }]}>
        <EmptyState
          title="Rüyalar yüklenemedi"
          message="İnternet bağlantınızı kontrol edin ve tekrar deneyin"
          iconName="cloud-offline-outline"
          actionLabel="Yeniden Dene"
          onAction={refetch}
        />
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={[styles.container, { backgroundColor: colors.background }]}>
      <FlatList
        data={dreams}
        renderItem={renderDream}
        keyExtractor={(item) => item.id}
        ListHeaderComponent={renderHeader}
        ListEmptyComponent={renderEmpty}
        ListFooterComponent={renderFooter}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={onRefresh}
            tintColor={colors.primary}
            colors={[colors.primary]}
          />
        }
        contentContainerStyle={dreams.length === 0 ? styles.emptyContainer : undefined}
        showsVerticalScrollIndicator={false}
        testID="dreams-list"
      />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
  },
  header: {
    padding: Spacing.lg,
    paddingBottom: Spacing.md,
  },
  title: {
    ...Typography.h1,
    marginBottom: Spacing.lg,
  },
  searchContainer: {
    flexDirection: 'row',
    alignItems: 'center',
    borderRadius: BorderRadius.md,
    paddingHorizontal: Spacing.md,
    paddingVertical: Spacing.sm,
  },
  searchIcon: {
    marginRight: Spacing.sm,
  },
  searchInput: {
    flex: 1,
    ...Typography.body,
    paddingVertical: Spacing.sm,
  },
  clearButton: {
    padding: Spacing.xs,
  },
  emptyContainer: {
    flexGrow: 1,
  },
  footer: {
    paddingVertical: Spacing.lg,
  },
});