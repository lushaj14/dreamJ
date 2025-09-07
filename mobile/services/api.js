import axios from 'axios';
import AsyncStorage from '@react-native-async-storage/async-storage';

const API_URL = 'http://192.168.1.44:8000';

const api = axios.create({
  baseURL: `${API_URL}/api`,
  timeout: 30000,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
});

// Storage helper for web/mobile compatibility
const storage = {
  getItem: async (key) => {
    if (typeof window !== 'undefined' && window.localStorage) {
      return localStorage.getItem(key);
    }
    return await AsyncStorage.getItem(key);
  },
  setItem: async (key, value) => {
    if (typeof window !== 'undefined' && window.localStorage) {
      localStorage.setItem(key, value);
      return;
    }
    await AsyncStorage.setItem(key, value);
  },
  removeItem: async (key) => {
    if (typeof window !== 'undefined' && window.localStorage) {
      localStorage.removeItem(key);
      return;
    }
    await AsyncStorage.removeItem(key);
  }
};

// Request interceptor - add auth token
api.interceptors.request.use(
  async (config) => {
    const token = await storage.getItem('userToken');
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

// Response interceptor - handle errors
api.interceptors.response.use(
  (response) => response,
  async (error) => {
    if (error.response?.status === 401) {
      await storage.removeItem('userToken');
      await storage.removeItem('userData');
    }
    return Promise.reject(error);
  }
);

// Auth API
export const authAPI = {
  login: async (email, password) => {
    const response = await api.post('/v1/auth/login', { email, password });
    const token = response.data.data?.access_token || response.data.access_token || response.data.token;
    const user = response.data.data?.user || response.data.user;
    if (token) {
      await storage.setItem('userToken', token);
      await storage.setItem('userData', JSON.stringify(user));
    }
    return { token, user };
  },

  register: async (name, email, password, privacyAccepted = false) => {
    const response = await api.post('/v1/auth/register', {
      name,
      email,
      password,
      password_confirmation: password,
      privacy_consents_given: privacyAccepted,
    });
    const token = response.data.data?.access_token || response.data.access_token || response.data.token;
    const user = response.data.data?.user || response.data.user;
    if (token) {
      await storage.setItem('userToken', token);
      await storage.setItem('userData', JSON.stringify(user));
    }
    return { token, user };
  },

  logout: async () => {
    // Only make API call, storage clearing is handled by AuthContext
    try {
      await api.post('/v1/auth/logout');
    } catch (error) {
      console.log('Logout API error:', error);
      throw error; // Re-throw to let AuthContext handle
    }
  },
};

// Dreams API
export const dreamsAPI = {
  getDreams: async (page = 1) => {
    const response = await api.get('/v1/dreams', { params: { page } });
    return response.data;
  },

  getDream: async (id) => {
    const response = await api.get(`/v1/dreams/${id}`);
    return response.data;
  },

  createDream: async (dreamData) => {
    // Map frontend data to backend schema
    const backendData = {
      content: dreamData.content,
      mood_before: dreamData.mood || null,
      mood_after: null, // We'll add this to frontend later
      sleep_quality: dreamData.sleep_quality || null,
      tags: dreamData.tags || null,
      dream_date: dreamData.date,
      recorded_at: new Date().toISOString(),
      privacy_level: 'private',
      request_analysis: true, // Auto-request analysis
      
      // Map dream_type to boolean flags
      is_lucid: dreamData.dream_type === 'lucid',
      is_nightmare: dreamData.dream_type === 'nightmare', 
      is_recurring: dreamData.dream_type === 'recurring',
    };

    // TODO: Handle image and voice files later
    // For now, we'll focus on text data
    
    const response = await api.post('/v1/dreams', backendData, {
      headers: {
        'Content-Type': 'application/json',
      },
    });
    return response.data;
  },

  deleteDream: async (id) => {
    const response = await api.delete(`/v1/dreams/${id}`);
    return response.data;
  },

  analyzeDream: async (dreamId) => {
    const response = await api.post(`/v1/dreams/${dreamId}/analyze`);
    return response.data;
  },

  getAnalysis: async (dreamId) => {
    const response = await api.get(`/v1/dreams/${dreamId}/analysis`);
    return response.data;
  },
};

// Offline storage
export const offlineStorage = {
  saveDreamLocally: async (dream) => {
    try {
      const localDreams = await AsyncStorage.getItem('localDreams');
      const dreams = localDreams ? JSON.parse(localDreams) : [];
      dreams.push({
        ...dream,
        id: `local_${Date.now()}`,
        synced: false,
        createdAt: new Date().toISOString(),
      });
      await AsyncStorage.setItem('localDreams', JSON.stringify(dreams));
      return true;
    } catch (error) {
      console.error('Error saving dream locally:', error);
      return false;
    }
  },

  getLocalDreams: async () => {
    try {
      const localDreams = await AsyncStorage.getItem('localDreams');
      return localDreams ? JSON.parse(localDreams) : [];
    } catch (error) {
      console.error('Error getting local dreams:', error);
      return [];
    }
  },

  syncDreams: async () => {
    try {
      const localDreams = await offlineStorage.getLocalDreams();
      const unsyncedDreams = localDreams.filter(dream => !dream.synced);
      
      for (const dream of unsyncedDreams) {
        try {
          await dreamsAPI.createDream(dream);
          dream.synced = true;
        } catch (error) {
          console.error('Error syncing dream:', error);
        }
      }
      
      await AsyncStorage.setItem('localDreams', JSON.stringify(localDreams));
      return true;
    } catch (error) {
      console.error('Error syncing dreams:', error);
      return false;
    }
  },
};

// Community API
export const communityAPI = {
  getFeed: async (page = 1) => {
    const response = await api.get('/v1/community/feed', { params: { page } });
    return response.data;
  },

  shareDream: async (dreamId, anonymous = true) => {
    const response = await api.post('/v1/community/posts', {
      dream_id: dreamId,
      anonymous,
    });
    return response.data;
  },

  reactToPost: async (postId, reactionType) => {
    const response = await api.post(`/v1/community/posts/${postId}/react`, {
      type: reactionType,
    });
    return response.data;
  },

  commentOnPost: async (postId, comment) => {
    const response = await api.post(`/v1/community/posts/${postId}/comments`, {
      comment,
    });
    return response.data;
  },

  reportPost: async (postId, reason) => {
    const response = await api.post(`/v1/community/posts/${postId}/report`, {
      reason,
    });
    return response.data;
  },
};

export default api;