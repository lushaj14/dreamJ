import { Tabs } from 'expo-router';
import { useColorScheme } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { FormattedMessage } from 'react-intl';

import { Colors } from '@/styles/colors';
import { useThemeStore } from '@/lib/theme';

type TabIconName = keyof typeof Ionicons.glyphMap;

interface TabBarIconProps {
  focused: boolean;
  color: string;
  size: number;
}

function TabBarIcon({ 
  name, 
  ...props 
}: TabBarIconProps & { name: TabIconName }) {
  return <Ionicons name={name} size={24} {...props} />;
}

export default function TabLayout() {
  const colorScheme = useColorScheme();
  const { theme } = useThemeStore();
  const effectiveTheme = theme === 'system' ? colorScheme : theme;

  const colors = Colors[effectiveTheme ?? 'light'];

  return (
    <Tabs
      screenOptions={{
        tabBarActiveTintColor: colors.primary,
        tabBarInactiveTintColor: colors.textSecondary,
        tabBarStyle: {
          backgroundColor: colors.background,
          borderTopColor: colors.border,
          height: 60,
          paddingBottom: 8,
          paddingTop: 8,
        },
        headerShown: false,
        tabBarLabelStyle: {
          fontSize: 12,
          fontWeight: '500',
        },
      }}
    >
      <Tabs.Screen
        name="index"
        options={{
          title: 'Kaydet',
          tabBarIcon: ({ color, focused }) => (
            <TabBarIcon
              name={focused ? 'add-circle' : 'add-circle-outline'}
              color={color}
              focused={focused}
              size={24}
            />
          ),
          tabBarAccessibilityLabel: 'Rüya Kaydet',
          tabBarTestID: 'tab-home',
        }}
      />
      <Tabs.Screen
        name="journal"
        options={{
          title: 'Günlük',
          tabBarIcon: ({ color, focused }) => (
            <TabBarIcon
              name={focused ? 'book' : 'book-outline'}
              color={color}
              focused={focused}
              size={24}
            />
          ),
          tabBarAccessibilityLabel: 'Rüya Günlüğü',
          tabBarTestID: 'tab-journal',
        }}
      />
      <Tabs.Screen
        name="community"
        options={{
          title: 'Topluluk',
          tabBarIcon: ({ color, focused }) => (
            <TabBarIcon
              name={focused ? 'people' : 'people-outline'}
              color={color}
              focused={focused}
              size={24}
            />
          ),
          tabBarAccessibilityLabel: 'Topluluk',
          tabBarTestID: 'tab-community',
        }}
      />
      <Tabs.Screen
        name="insights"
        options={{
          title: 'İçgörüler',
          tabBarIcon: ({ color, focused }) => (
            <TabBarIcon
              name={focused ? 'analytics' : 'analytics-outline'}
              color={color}
              focused={focused}
              size={24}
            />
          ),
          tabBarAccessibilityLabel: 'İçgörüler ve Raporlar',
          tabBarTestID: 'tab-insights',
        }}
      />
      <Tabs.Screen
        name="profile"
        options={{
          title: 'Profil',
          tabBarIcon: ({ color, focused }) => (
            <TabBarIcon
              name={focused ? 'person' : 'person-outline'}
              color={color}
              focused={focused}
              size={24}
            />
          ),
          tabBarAccessibilityLabel: 'Profil ve Ayarlar',
          tabBarTestID: 'tab-profile',
        }}
      />
    </Tabs>
  );
}