import { MMKV } from 'react-native-mmkv';

// Create MMKV instances for different data types
export const storage = new MMKV({
  id: 'default',
});

export const secureStorage = new MMKV({
  id: 'secure',
  encryptionKey: 'your-encryption-key', // In production, generate this dynamically
});

export const cacheStorage = new MMKV({
  id: 'cache',
});

// Generic storage interface
interface StorageAdapter {
  setItem(key: string, value: string): Promise<void> | void;
  getItem(key: string): Promise<string | null> | string | null;
  removeItem(key: string): Promise<void> | void;
  clear?(): Promise<void> | void;
}

// MMKV adapter for React Query persistence
export const mmkvStorageAdapter: StorageAdapter = {
  setItem: (key: string, value: string) => {
    storage.set(key, value);
  },
  getItem: (key: string) => {
    const value = storage.getString(key);
    return value ?? null;
  },
  removeItem: (key: string) => {
    storage.delete(key);
  },
  clear: () => {
    storage.clearAll();
  },
};

// Secure storage adapter for sensitive data
export const secureStorageAdapter: StorageAdapter = {
  setItem: (key: string, value: string) => {
    secureStorage.set(key, value);
  },
  getItem: (key: string) => {
    const value = secureStorage.getString(key);
    return value ?? null;
  },
  removeItem: (key: string) => {
    secureStorage.delete(key);
  },
  clear: () => {
    secureStorage.clearAll();
  },
};

// Cache storage adapter for temporary data
export const cacheStorageAdapter: StorageAdapter = {
  setItem: (key: string, value: string) => {
    cacheStorage.set(key, value);
  },
  getItem: (key: string) => {
    const value = cacheStorage.getString(key);
    return value ?? null;
  },
  removeItem: (key: string) => {
    cacheStorage.delete(key);
  },
  clear: () => {
    cacheStorage.clearAll();
  },
};

// Utility functions
export function getStorageSize(storageInstance: MMKV): number {
  return storageInstance.size;
}

export function clearExpiredCache(maxAge: number = 24 * 60 * 60 * 1000): void {
  const keys = cacheStorage.getAllKeys();
  const now = Date.now();
  
  keys.forEach(key => {
    if (key.endsWith('_timestamp')) {
      const timestamp = cacheStorage.getNumber(key);
      if (timestamp && now - timestamp > maxAge) {
        const dataKey = key.replace('_timestamp', '');
        cacheStorage.delete(dataKey);
        cacheStorage.delete(key);
      }
    }
  });
}

// Dream cache utilities for offline support
export interface CachedDream {
  id?: string;
  content: string;
  audioUrl?: string;
  tags: string[];
  isPrivate: boolean;
  timestamp: number;
  synced: boolean;
}

const PENDING_DREAMS_KEY = 'pending_dreams';

export function cachePendingDream(dream: Omit<CachedDream, 'timestamp' | 'synced'>): void {
  const pendingDreams = getPendingDreams();
  const dreamWithMeta: CachedDream = {
    ...dream,
    timestamp: Date.now(),
    synced: false,
  };
  
  pendingDreams.push(dreamWithMeta);
  storage.set(PENDING_DREAMS_KEY, JSON.stringify(pendingDreams));
}

export function getPendingDreams(): CachedDream[] {
  try {
    const cached = storage.getString(PENDING_DREAMS_KEY);
    return cached ? JSON.parse(cached) : [];
  } catch (error) {
    console.error('Error reading pending dreams:', error);
    return [];
  }
}

export function markDreamAsSynced(timestamp: number): void {
  const pendingDreams = getPendingDreams();
  const updated = pendingDreams.map(dream =>
    dream.timestamp === timestamp ? { ...dream, synced: true } : dream
  );
  
  storage.set(PENDING_DREAMS_KEY, JSON.stringify(updated));
}

export function removeSyncedDreams(): void {
  const pendingDreams = getPendingDreams();
  const unsynced = pendingDreams.filter(dream => !dream.synced);
  
  storage.set(PENDING_DREAMS_KEY, JSON.stringify(unsynced));
}

export function clearPendingDreams(): void {
  storage.delete(PENDING_DREAMS_KEY);
}

// Network status cache
const NETWORK_STATUS_KEY = 'network_status';
const LAST_SYNC_KEY = 'last_sync';

export function setNetworkStatus(isOnline: boolean): void {
  storage.set(NETWORK_STATUS_KEY, isOnline);
}

export function getNetworkStatus(): boolean {
  return storage.getBoolean(NETWORK_STATUS_KEY) ?? true;
}

export function setLastSyncTime(timestamp: number = Date.now()): void {
  storage.set(LAST_SYNC_KEY, timestamp);
}

export function getLastSyncTime(): number {
  return storage.getNumber(LAST_SYNC_KEY) ?? 0;
}