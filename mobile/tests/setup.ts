import '@testing-library/jest-native/extend-expect';

// Mock modules that are not available in test environment
jest.mock('expo-constants', () => ({
  expoConfig: {
    extra: {
      apiUrl: 'http://localhost:8080/api/v1',
      adsEnabled: 'true',
    },
  },
}));

jest.mock('react-native-mmkv', () => {
  const mockStorage = new Map();
  
  return {
    MMKV: jest.fn().mockImplementation(() => ({
      set: jest.fn((key: string, value: any) => mockStorage.set(key, value)),
      getString: jest.fn((key: string) => mockStorage.get(key) || null),
      getNumber: jest.fn((key: string) => {
        const value = mockStorage.get(key);
        return typeof value === 'number' ? value : undefined;
      }),
      getBoolean: jest.fn((key: string) => {
        const value = mockStorage.get(key);
        return typeof value === 'boolean' ? value : undefined;
      }),
      delete: jest.fn((key: string) => mockStorage.delete(key)),
      clearAll: jest.fn(() => mockStorage.clear()),
      getAllKeys: jest.fn(() => Array.from(mockStorage.keys())),
      size: mockStorage.size,
    })),
  };
});

jest.mock('expo-router', () => ({
  Stack: ({ children }: any) => children,
  Tabs: ({ children }: any) => children,
}));

jest.mock('expo-haptics', () => ({
  impactAsync: jest.fn(),
  ImpactFeedbackStyle: {
    Light: 'light',
    Medium: 'medium',
    Heavy: 'heavy',
  },
}));

jest.mock('expo-av', () => ({
  Audio: {
    requestPermissionsAsync: jest.fn(() => 
      Promise.resolve({ status: 'granted' })
    ),
    setAudioModeAsync: jest.fn(() => Promise.resolve()),
    Recording: {
      createAsync: jest.fn(() => 
        Promise.resolve({
          recording: {
            stopAndUnloadAsync: jest.fn(),
            getURI: jest.fn(() => 'mock-audio-uri'),
          },
        })
      ),
    },
    RecordingOptionsPresets: {
      HIGH_QUALITY: {},
    },
  },
}));

jest.mock('react-native-toast-message', () => ({
  show: jest.fn(),
  hide: jest.fn(),
}));

jest.mock('@react-native-async-storage/async-storage', () => ({
  getItem: jest.fn(),
  setItem: jest.fn(),
  removeItem: jest.fn(),
  clear: jest.fn(),
}));

// Mock Intl for date formatting
global.Intl = {
  ...global.Intl,
  DateTimeFormat: jest.fn(() => ({
    format: jest.fn(() => '1 day ago'),
  })) as any,
};

// Global test utilities
global.console = {
  ...console,
  // Suppress expected warnings in tests
  warn: jest.fn(),
  error: jest.fn(),
};