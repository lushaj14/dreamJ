import React from 'react';
import { View, Text, StyleSheet, ScrollView, TouchableOpacity } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { FormattedMessage } from 'react-intl';

import { Colors, Typography, Spacing, BorderRadius } from '@/styles';
import { useTheme } from '@/hooks/useTheme';
import { useThemeStore } from '@/lib/theme';

interface SettingItemProps {
  icon: keyof typeof Ionicons.glyphMap;
  title: string;
  subtitle?: string;
  onPress: () => void;
  showArrow?: boolean;
  testID?: string;
}

function SettingItem({ 
  icon, 
  title, 
  subtitle, 
  onPress, 
  showArrow = true, 
  testID 
}: SettingItemProps) {
  const { colors } = useTheme();
  
  return (
    <TouchableOpacity
      style={[styles.settingItem, { backgroundColor: colors.surface }]}
      onPress={onPress}
      testID={testID}
    >
      <Ionicons name={icon} size={24} color={colors.textSecondary} />
      <View style={styles.settingContent}>
        <Text style={[styles.settingTitle, { color: colors.text }]}>
          {title}
        </Text>
        {subtitle && (
          <Text style={[styles.settingSubtitle, { color: colors.textSecondary }]}>
            {subtitle}
          </Text>
        )}
      </View>
      {showArrow && (
        <Ionicons name="chevron-forward" size={20} color={colors.textTertiary} />
      )}
    </TouchableOpacity>
  );
}

export function ProfileScreen() {
  const { colors } = useTheme();
  const { theme, setTheme } = useThemeStore();

  const toggleTheme = () => {
    const themes = ['light', 'dark', 'system'] as const;
    const currentIndex = themes.indexOf(theme);
    const nextTheme = themes[(currentIndex + 1) % themes.length];
    setTheme(nextTheme);
  };

  const getThemeText = () => {
    switch (theme) {
      case 'light': return 'Açık Tema';
      case 'dark': return 'Koyu Tema';
      case 'system': return 'Sistem Teması';
    }
  };

  return (
    <SafeAreaView style={[styles.container, { backgroundColor: colors.background }]}>
      <ScrollView style={styles.scrollView}>
        <View style={styles.header}>
          <Text style={[styles.title, { color: colors.text }]}>
            <FormattedMessage id="profile.title" />
          </Text>
        </View>

        {/* User Info */}
        <View style={[styles.userCard, { backgroundColor: colors.surface }]}>
          <View style={[styles.avatar, { backgroundColor: colors.primary }]}>
            <Ionicons name="person" size={32} color="#FFFFFF" />
          </View>
          <View style={styles.userInfo}>
            <Text style={[styles.userName, { color: colors.text }]}>
              Kullanıcı
            </Text>
            <Text style={[styles.userEmail, { color: colors.textSecondary }]}>
              user@example.com
            </Text>
          </View>
        </View>

        {/* Settings */}
        <View style={styles.section}>
          <Text style={[styles.sectionTitle, { color: colors.text }]}>
            Ayarlar
          </Text>
          
          <SettingItem
            icon="color-palette-outline"
            title="Tema"
            subtitle={getThemeText()}
            onPress={toggleTheme}
            testID="theme-setting"
          />
          
          <SettingItem
            icon="notifications-outline"
            title="Bildirimler"
            subtitle="Günlük hatırlatma ve analizler"
            onPress={() => {}}
            testID="notifications-setting"
          />
          
          <SettingItem
            icon="language-outline"
            title="Dil"
            subtitle="Türkçe"
            onPress={() => {}}
            testID="language-setting"
          />
        </View>

        {/* Premium */}
        <View style={styles.section}>
          <Text style={[styles.sectionTitle, { color: colors.text }]}>
            Premium
          </Text>
          
          <SettingItem
            icon="star-outline"
            title="Premium'a Geç"
            subtitle="Gelişmiş analiz ve özellikler"
            onPress={() => {}}
            testID="premium-setting"
          />
        </View>

        {/* Privacy & Legal */}
        <View style={styles.section}>
          <Text style={[styles.sectionTitle, { color: colors.text }]}>
            Gizlilik & Yasal
          </Text>
          
          <SettingItem
            icon="shield-checkmark-outline"
            title="Gizlilik"
            subtitle="Veri ve güvenlik ayarları"
            onPress={() => {}}
            testID="privacy-setting"
          />
          
          <SettingItem
            icon="document-text-outline"
            title="Kullanım Şartları"
            onPress={() => {}}
            testID="terms-setting"
          />
          
          <SettingItem
            icon="help-circle-outline"
            title="Yardım & Destek"
            onPress={() => {}}
            testID="help-setting"
          />
        </View>

        {/* Account */}
        <View style={styles.section}>
          <SettingItem
            icon="log-out-outline"
            title="Çıkış Yap"
            onPress={() => {}}
            showArrow={false}
            testID="logout-setting"
          />
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
  },
  scrollView: {
    flex: 1,
  },
  header: {
    padding: Spacing.lg,
    paddingBottom: Spacing.md,
  },
  title: {
    ...Typography.h1,
  },
  userCard: {
    flexDirection: 'row',
    alignItems: 'center',
    margin: Spacing.lg,
    padding: Spacing.lg,
    borderRadius: BorderRadius.lg,
  },
  avatar: {
    width: 64,
    height: 64,
    borderRadius: 32,
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: Spacing.lg,
  },
  userInfo: {
    flex: 1,
  },
  userName: {
    ...Typography.h3,
    marginBottom: Spacing.xs,
  },
  userEmail: {
    ...Typography.body,
  },
  section: {
    margin: Spacing.lg,
  },
  sectionTitle: {
    ...Typography.h4,
    marginBottom: Spacing.md,
  },
  settingItem: {
    flexDirection: 'row',
    alignItems: 'center',
    padding: Spacing.lg,
    borderRadius: BorderRadius.md,
    marginBottom: Spacing.sm,
  },
  settingContent: {
    flex: 1,
    marginLeft: Spacing.md,
  },
  settingTitle: {
    ...Typography.body,
    fontWeight: '500',
  },
  settingSubtitle: {
    ...Typography.bodySmall,
    marginTop: 2,
  },
});