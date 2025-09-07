// Simple ShareCard for web - no native dependencies
import React from 'react';
import { View, Text, Modal, TouchableOpacity, StyleSheet, Platform } from 'react-native';
import { Ionicons } from '@expo/vector-icons';

export default function ShareCard({ dream, visible, onClose }) {
  if (Platform.OS === 'web') {
    // Simple fallback for web
    return (
      <Modal
        animationType="slide"
        transparent={false}
        visible={visible}
        onRequestClose={onClose}
      >
        <View style={styles.container}>
          <View style={styles.header}>
            <TouchableOpacity onPress={onClose}>
              <Ionicons name="close" size={28} color="#fff" />
            </TouchableOpacity>
            <Text style={styles.headerTitle}>Paylaşım Kartı</Text>
            <View style={{ width: 28 }} />
          </View>
          <View style={styles.content}>
            <Text style={styles.notAvailable}>
              Bu özellik şu anda web'de kullanılamıyor.
              Lütfen mobil uygulamayı kullanın.
            </Text>
          </View>
        </View>
      </Modal>
    );
  }
  
  // For mobile, try to load the native version
  const ShareCardNative = require('./ShareCard.native').default;
  return <ShareCardNative dream={dream} visible={visible} onClose={onClose} />;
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
  content: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    padding: 20,
  },
  notAvailable: {
    color: '#8b7fdf',
    fontSize: 16,
    textAlign: 'center',
  },
});