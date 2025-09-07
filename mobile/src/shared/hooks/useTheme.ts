import { useColorScheme } from 'react-native';
import { Colors } from '@/styles/colors';
import { useThemeStore } from '@/lib/theme';

export function useTheme() {
  const systemColorScheme = useColorScheme();
  const { theme } = useThemeStore();
  
  const effectiveTheme = theme === 'system' ? (systemColorScheme || 'light') : theme;
  const colors = Colors[effectiveTheme];
  
  return {
    theme: effectiveTheme,
    colors,
    isDark: effectiveTheme === 'dark',
  };
}