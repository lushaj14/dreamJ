import axios, { AxiosInstance, AxiosRequestConfig, AxiosResponse } from 'axios';
import Constants from 'expo-constants';
import { MMKV } from 'react-native-mmkv';

const storage = new MMKV();
const TOKEN_KEY = 'auth_token';

// Create axios instance
const apiClient: AxiosInstance = axios.create({
  baseURL: Constants.expoConfig?.extra?.apiUrl || 'http://localhost:8080/api/v1',
  timeout: 30000,
  headers: {
    'Content-Type': 'application/json',
  },
});

// Request interceptor to add auth token
apiClient.interceptors.request.use(
  (config: AxiosRequestConfig) => {
    const token = storage.getString(TOKEN_KEY);
    
    if (token && config.headers) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    
    // Add request ID for tracking
    config.headers = {
      ...config.headers,
      'X-Request-ID': generateRequestId(),
    };
    
    return config;
  },
  (error) => {
    console.error('Request interceptor error:', error);
    return Promise.reject(error);
  }
);

// Response interceptor for error handling
apiClient.interceptors.response.use(
  (response: AxiosResponse) => response,
  async (error) => {
    const { response } = error;
    
    // Handle different error types
    if (response?.status === 401) {
      // Token expired or invalid
      storage.delete(TOKEN_KEY);
      // Redirect to login screen if needed
    } else if (response?.status === 429) {
      // Rate limit exceeded
      console.warn('Rate limit exceeded');
    } else if (!response) {
      // Network error
      console.error('Network error:', error.message);
    }
    
    // Log error for debugging
    console.error('API Error:', {
      url: error.config?.url,
      method: error.config?.method,
      status: response?.status,
      data: response?.data,
    });
    
    return Promise.reject(error);
  }
);

// Utility functions
function generateRequestId(): string {
  return Math.random().toString(36).substring(2) + Date.now().toString(36);
}

export function setAuthToken(token: string): void {
  storage.set(TOKEN_KEY, token);
}

export function getAuthToken(): string | undefined {
  return storage.getString(TOKEN_KEY);
}

export function clearAuthToken(): void {
  storage.delete(TOKEN_KEY);
}

export { apiClient };