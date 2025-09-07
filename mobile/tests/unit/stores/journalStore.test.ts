import { useJournalStore } from '@/features/journal/store/slice';

// Mock AsyncStorage
const mockAsyncStorage = {
  getItem: jest.fn(),
  setItem: jest.fn(),
  removeItem: jest.fn(),
};

jest.mock('@react-native-async-storage/async-storage', () => mockAsyncStorage);

describe('Journal Store', () => {
  beforeEach(() => {
    // Reset store state
    useJournalStore.getState().clearCurrentDream();
    useJournalStore.getState().resetFilters();
    
    // Clear mock calls
    jest.clearAllMocks();
  });

  describe('Recording State', () => {
    it('should set recording state correctly', () => {
      const { setRecording } = useJournalStore.getState();
      
      expect(useJournalStore.getState().isRecording).toBe(false);
      
      setRecording(true);
      expect(useJournalStore.getState().isRecording).toBe(true);
      
      setRecording(false);
      expect(useJournalStore.getState().isRecording).toBe(false);
    });

    it('should reset recording duration when stopping recording', () => {
      const { setRecording, setRecordingDuration } = useJournalStore.getState();
      
      setRecordingDuration(30);
      expect(useJournalStore.getState().recordingDuration).toBe(30);
      
      setRecording(false);
      expect(useJournalStore.getState().recordingDuration).toBe(0);
    });
  });

  describe('Dream Text State', () => {
    it('should update current dream text', () => {
      const { setCurrentDreamText } = useJournalStore.getState();
      const testText = 'I had a dream about flying';
      
      setCurrentDreamText(testText);
      expect(useJournalStore.getState().currentDreamText).toBe(testText);
    });

    it('should clear dream text when clearing current dream', () => {
      const { setCurrentDreamText, clearCurrentDream } = useJournalStore.getState();
      
      setCurrentDreamText('Some dream text');
      expect(useJournalStore.getState().currentDreamText).toBe('Some dream text');
      
      clearCurrentDream();
      expect(useJournalStore.getState().currentDreamText).toBe('');
    });
  });

  describe('Filters State', () => {
    it('should update filters correctly', () => {
      const { setFilters } = useJournalStore.getState();
      const newFilters = {
        hasAnalysis: true,
        themes: ['mystical'],
        tags: ['lucid'],
        searchText: 'flying',
      };
      
      setFilters(newFilters);
      expect(useJournalStore.getState().filters).toEqual(newFilters);
    });

    it('should reset filters to default', () => {
      const { setFilters, resetFilters } = useJournalStore.getState();
      
      // Set some filters first
      setFilters({
        hasAnalysis: true,
        themes: ['mystical'],
        tags: ['lucid'],
        searchText: 'flying',
      });
      
      // Reset to default
      resetFilters();
      
      const { filters, searchText } = useJournalStore.getState();
      expect(filters.hasAnalysis).toBeUndefined();
      expect(filters.themes).toEqual([]);
      expect(filters.tags).toEqual([]);
      expect(searchText).toBe('');
    });
  });

  describe('Search State', () => {
    it('should update search text and filters', () => {
      const { setSearchText } = useJournalStore.getState();
      const searchQuery = 'nightmare';
      
      setSearchText(searchQuery);
      
      const { searchText, filters } = useJournalStore.getState();
      expect(searchText).toBe(searchQuery);
      expect(filters.searchText).toBe(searchQuery);
    });
  });

  describe('Selected Dream State', () => {
    it('should set and clear selected dream', () => {
      const { setSelectedDream } = useJournalStore.getState();
      const mockDream = {
        id: '123',
        userId: 'user1',
        content: 'Test dream',
        recordedAt: '2023-01-01',
        createdAt: '2023-01-01',
        updatedAt: '2023-01-01',
        tags: [],
        isPrivate: false,
      };
      
      setSelectedDream(mockDream);
      expect(useJournalStore.getState().selectedDream).toEqual(mockDream);
      
      setSelectedDream(null);
      expect(useJournalStore.getState().selectedDream).toBeNull();
    });
  });

  describe('Analysis State', () => {
    it('should set analyzing state correctly', () => {
      const { setAnalyzing } = useJournalStore.getState();
      
      expect(useJournalStore.getState().isAnalyzing).toBe(false);
      
      setAnalyzing(true);
      expect(useJournalStore.getState().isAnalyzing).toBe(true);
      
      setAnalyzing(false);
      expect(useJournalStore.getState().isAnalyzing).toBe(false);
    });

    it('should clear analyzing state when clearing current dream', () => {
      const { setAnalyzing, clearCurrentDream } = useJournalStore.getState();
      
      setAnalyzing(true);
      expect(useJournalStore.getState().isAnalyzing).toBe(true);
      
      clearCurrentDream();
      expect(useJournalStore.getState().isAnalyzing).toBe(false);
    });
  });
});