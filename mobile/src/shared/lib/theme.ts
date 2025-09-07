import { create } from 'zustand';
import { persist } from 'zustand/middleware';
import AsyncStorage from '@react-native-async-storage/async-storage';

type ThemeMode = 'light' | 'dark' | 'system';

interface ThemeState {
  theme: ThemeMode;
  setTheme: (theme: ThemeMode) => void;
}

export const useThemeStore = create<ThemeState>()(
  persist(
    (set) => ({
      theme: 'system',
      setTheme: (theme: ThemeMode) => set({ theme }),
    }),
    {
      name: 'theme-storage',
      storage: {
        getItem: (name: string) => {
          return AsyncStorage.getItem(name);
        },
        setItem: (name: string, value: string) => {
          return AsyncStorage.setItem(name, value);
        },
        removeItem: (name: string) => {
          return AsyncStorage.removeItem(name);
        },
      },
    }
  )
);