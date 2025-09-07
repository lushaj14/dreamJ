import axios from 'axios';
import AsyncStorage from '@react-native-async-storage/async-storage';

const API_URL = 'http://127.0.0.1:8000';

const api = axios.create({
  baseURL: `${API_URL}/api`,
  timeout: 30000,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
});

// Request interceptor - add auth token
api.interceptors.request.use(
  async (config) => {
    const token = await AsyncStorage.getItem('userToken');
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
      await AsyncStorage.removeItem('userToken');
      await AsyncStorage.removeItem('userData');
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
      await AsyncStorage.setItem('userToken', token);
      await AsyncStorage.setItem('userData', JSON.stringify(user));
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
      await AsyncStorage.setItem('userToken', token);
      await AsyncStorage.setItem('userData', JSON.stringify(user));
    }
    return { token, user };
  },

  logout: async () => {
    try {
      await api.post('/v1/auth/logout');
    } catch (error) {
      console.log('Logout error:', error);
    } finally {
      await AsyncStorage.removeItem('userToken');
      await AsyncStorage.removeItem('userData');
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
    const formData = new FormData();
    
    formData.append('title', dreamData.title);
    formData.append('content', dreamData.content);
    formData.append('mood', dreamData.mood || 'calm');
    formData.append('dream_type', dreamData.dream_type || 'normal');
    formData.append('sleep_quality', dreamData.sleep_quality.toString());
    formData.append('date', dreamData.date);
    
    if (dreamData.tags && dreamData.tags.length > 0) {
      formData.append('tags', JSON.stringify(dreamData.tags));
    }
    
    if (dreamData.image_uri) {
      formData.append('image', {
        uri: dreamData.image_uri,
        type: 'image/jpeg',
        name: 'dream_image.jpg',
      });
    }
    
    if (dreamData.voice_recording_uri) {
      formData.append('voice_recording', {
        uri: dreamData.voice_recording_uri,
        type: 'audio/m4a',
        name: 'dream_audio.m4a',
      });
    }
    
    const response = await api.post('/v1/dreams', formData, {
      headers: {
        'Content-Type': 'multipart/form-data',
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