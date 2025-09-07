import { create } from 'zustand';
import { persist } from 'zustand/middleware';
import AsyncStorage from '@react-native-async-storage/async-storage';

import { Dream, DreamFilters } from '../model/types';

interface JournalState {
  // UI State
  isRecording: boolean;
  isAnalyzing: boolean;
  currentDreamText: string;
  recordingDuration: number;
  
  // Filters and Search
  filters: DreamFilters;
  searchText: string;
  
  // Current dream being viewed/edited
  selectedDream: Dream | null;
  
  // Actions
  setRecording: (isRecording: boolean) => void;
  setAnalyzing: (isAnalyzing: boolean) => void;
  setCurrentDreamText: (text: string) => void;
  setRecordingDuration: (duration: number) => void;
  setFilters: (filters: DreamFilters) => void;
  setSearchText: (text: string) => void;
  setSelectedDream: (dream: Dream | null) => void;
  clearCurrentDream: () => void;
  resetFilters: () => void;
}

const defaultFilters: DreamFilters = {
  hasAnalysis: undefined,
  themes: [],
  tags: [],
  searchText: '',
};

export const useJournalStore = create<JournalState>()(
  persist(
    (set, get) => ({
      // Initial state
      isRecording: false,
      isAnalyzing: false,
      currentDreamText: '',
      recordingDuration: 0,
      filters: defaultFilters,
      searchText: '',
      selectedDream: null,
      
      // Actions
      setRecording: (isRecording: boolean) => {
        set({ isRecording });
        if (!isRecording) {
          set({ recordingDuration: 0 });
        }
      },
      
      setAnalyzing: (isAnalyzing: boolean) => set({ isAnalyzing }),
      
      setCurrentDreamText: (text: string) => set({ currentDreamText: text }),
      
      setRecordingDuration: (duration: number) => set({ recordingDuration: duration }),
      
      setFilters: (filters: DreamFilters) => set({ filters }),
      
      setSearchText: (text: string) => {
        set({ searchText: text });
        // Update filters with search text
        const currentFilters = get().filters;
        set({ filters: { ...currentFilters, searchText: text } });
      },
      
      setSelectedDream: (dream: Dream | null) => set({ selectedDream: dream }),
      
      clearCurrentDream: () => set({ 
        currentDreamText: '', 
        recordingDuration: 0,
        isRecording: false,
        isAnalyzing: false 
      }),
      
      resetFilters: () => set({ 
        filters: defaultFilters,
        searchText: '' 
      }),
    }),
    {
      name: 'journal-storage',
      storage: {
        getItem: (name: string) => AsyncStorage.getItem(name),
        setItem: (name: string, value: string) => AsyncStorage.setItem(name, value),
        removeItem: (name: string) => AsyncStorage.removeItem(name),
      },
      // Only persist certain fields
      partialize: (state) => ({
        filters: state.filters,
        searchText: state.searchText,
      }),
    }
  )
);