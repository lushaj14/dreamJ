import { create } from 'zustand';
import { persist } from 'zustand/middleware';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { getLocales } from 'expo-localization';

type SupportedLocale = 'tr-TR' | 'en-US';

interface LocalizationState {
  locale: SupportedLocale;
  setLocale: (locale: SupportedLocale) => void;
}

const defaultLocale: SupportedLocale = 
  getLocales()[0]?.languageTag === 'tr-TR' ? 'tr-TR' : 'en-US';

export const useLocalizationStore = create<LocalizationState>()(
  persist(
    (set) => ({
      locale: defaultLocale,
      setLocale: (locale: SupportedLocale) => set({ locale }),
    }),
    {
      name: 'localization-storage',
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