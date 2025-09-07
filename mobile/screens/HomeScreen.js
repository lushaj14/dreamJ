import React from 'react';
import { StyleSheet, Text, View, ScrollView, TouchableOpacity, SafeAreaView } from 'react-native';

export default function HomeScreen() {
  return (
    <SafeAreaView style={styles.container}>
      <ScrollView style={styles.scrollView}>
        {/* Header */}
        <View style={styles.header}>
          <Text style={styles.headerTitle}>DreamJournal</Text>
          <Text style={styles.headerSubtitle}>Rüyalarınızı Keşfedin</Text>
        </View>

        {/* Stats Cards */}
        <View style={styles.statsContainer}>
          <View style={styles.statCard}>
            <Text style={styles.statNumber}>12</Text>
            <Text style={styles.statLabel}>Rüya</Text>
          </View>
          <View style={styles.statCard}>
            <Text style={styles.statNumber}>3</Text>
            <Text style={styles.statLabel}>Bu Hafta</Text>
          </View>
          <View style={styles.statCard}>
            <Text style={styles.statNumber}>85%</Text>
            <Text style={styles.statLabel}>Hatırlama</Text>
          </View>
        </View>

        {/* Recent Dreams */}
        <View style={styles.section}>
          <Text style={styles.sectionTitle}>Son Rüyalar</Text>
          
          {[1, 2, 3].map((item) => (
            <TouchableOpacity key={item} style={styles.dreamCard}>
              <View style={styles.dreamHeader}>
                <Text style={styles.dreamTitle}>Uçan Rüya #{item}</Text>
                <Text style={styles.dreamDate}>Bugün</Text>
              </View>
              <Text style={styles.dreamPreview}>
                Bulutların üzerinde uçuyordum, her şey çok gerçekçiydi...
              </Text>
              <View style={styles.dreamTags}>
                <View style={styles.tag}>
                  <Text style={styles.tagText}>Lucid</Text>
                </View>
                <View style={styles.tag}>
                  <Text style={styles.tagText}>Uçma</Text>
                </View>
              </View>
            </TouchableOpacity>
          ))}
        </View>

        {/* Quick Actions */}
        <TouchableOpacity style={styles.primaryButton}>
          <Text style={styles.primaryButtonText}>+ Yeni Rüya Ekle</Text>
        </TouchableOpacity>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#0a0118',
  },
  scrollView: {
    flex: 1,
  },
  header: {
    padding: 20,
    paddingTop: 40,
    alignItems: 'center',
  },
  headerTitle: {
    fontSize: 32,
    fontWeight: 'bold',
    color: '#fff',
    marginBottom: 8,
  },
  headerSubtitle: {
    fontSize: 16,
    color: '#8b7fdf',
  },
  statsContainer: {
    flexDirection: 'row',
    justifyContent: 'space-around',
    paddingHorizontal: 20,
    marginTop: 20,
  },
  statCard: {
    backgroundColor: '#1a0f2e',
    borderRadius: 16,
    padding: 20,
    alignItems: 'center',
    flex: 1,
    marginHorizontal: 5,
    borderWidth: 1,
    borderColor: '#2d1f4e',
  },
  statNumber: {
    fontSize: 24,
    fontWeight: 'bold',
    color: '#8b7fdf',
    marginBottom: 4,
  },
  statLabel: {
    fontSize: 12,
    color: '#6b6b6b',
  },
  section: {
    padding: 20,
  },
  sectionTitle: {
    fontSize: 20,
    fontWeight: 'bold',
    color: '#fff',
    marginBottom: 16,
  },
  dreamCard: {
    backgroundColor: '#1a0f2e',
    borderRadius: 16,
    padding: 16,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: '#2d1f4e',
  },
  dreamHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    marginBottom: 8,
  },
  dreamTitle: {
    fontSize: 16,
    fontWeight: '600',
    color: '#fff',
  },
  dreamDate: {
    fontSize: 12,
    color: '#6b6b6b',
  },
  dreamPreview: {
    fontSize: 14,
    color: '#a0a0a0',
    marginBottom: 12,
    lineHeight: 20,
  },
  dreamTags: {
    flexDirection: 'row',
    gap: 8,
  },
  tag: {
    backgroundColor: '#2d1f4e',
    paddingHorizontal: 12,
    paddingVertical: 4,
    borderRadius: 12,
    marginRight: 8,
  },
  tagText: {
    fontSize: 12,
    color: '#8b7fdf',
  },
  primaryButton: {
    backgroundColor: '#6b5dd3',
    borderRadius: 16,
    padding: 18,
    marginHorizontal: 20,
    marginBottom: 20,
    alignItems: 'center',
  },
  primaryButtonText: {
    color: '#fff',
    fontSize: 16,
    fontWeight: '600',
  },
});