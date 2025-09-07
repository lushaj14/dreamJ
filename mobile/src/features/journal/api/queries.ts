import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import Toast from 'react-native-toast-message';

import { apiClient } from '@/api/client';
import {
  Dream,
  DreamCreateInput,
  DreamUpdateInput,
  DreamFilters,
  DreamListResponse,
  DreamListResponseSchema,
  DreamSchema,
  ApiResponseSchema,
  DreamCreateInputSchema,
} from '@/api/schemas';

// Query keys
export const dreamKeys = {
  all: ['dreams'] as const,
  lists: () => [...dreamKeys.all, 'list'] as const,
  list: (filters: DreamFilters) => [...dreamKeys.lists(), filters] as const,
  details: () => [...dreamKeys.all, 'detail'] as const,
  detail: (id: string) => [...dreamKeys.details(), id] as const,
  analysis: (id: string) => [...dreamKeys.detail(id), 'analysis'] as const,
};

// Fetch dreams list with filters
export function useDreamsList(filters: DreamFilters = {}) {
  return useQuery({
    queryKey: dreamKeys.list(filters),
    queryFn: async (): Promise<DreamListResponse> => {
      const response = await apiClient.get('/dreams', { params: filters });
      return DreamListResponseSchema.parse(response.data.data);
    },
    staleTime: 1000 * 60 * 5, // 5 minutes
    gcTime: 1000 * 60 * 10, // 10 minutes
  });
}

// Fetch single dream
export function useDream(dreamId: string) {
  return useQuery({
    queryKey: dreamKeys.detail(dreamId),
    queryFn: async (): Promise<Dream> => {
      const response = await apiClient.get(`/dreams/${dreamId}`);
      return DreamSchema.parse(response.data.data);
    },
    enabled: !!dreamId,
    staleTime: 1000 * 60 * 5,
  });
}

// Create dream mutation
export function useDreamMutation() {
  const queryClient = useQueryClient();
  
  return useMutation({
    mutationFn: async (input: DreamCreateInput): Promise<Dream> => {
      // Validate input
      const validatedInput = DreamCreateInputSchema.parse(input);
      
      const response = await apiClient.post('/dreams', validatedInput);
      return DreamSchema.parse(response.data.data);
    },
    onSuccess: (newDream) => {
      // Invalidate dreams list
      queryClient.invalidateQueries({ queryKey: dreamKeys.lists() });
      
      // Add to cache
      queryClient.setQueryData(dreamKeys.detail(newDream.id), newDream);
      
      // Show success message
      Toast.show({
        type: 'success',
        text1: 'Rüya kaydedildi',
        text2: 'AI analizi başlatıldı',
      });
    },
    onError: (error: any) => {
      console.error('Dream creation failed:', error);
      
      const message = error.response?.data?.message || 'Rüya kaydedilemedi';
      Toast.show({
        type: 'error',
        text1: 'Hata',
        text2: message,
      });
    },
  });
}

// Update dream mutation
export function useUpdateDreamMutation() {
  const queryClient = useQueryClient();
  
  return useMutation({
    mutationFn: async ({ dreamId, input }: { dreamId: string; input: DreamUpdateInput }): Promise<Dream> => {
      const response = await apiClient.patch(`/dreams/${dreamId}`, input);
      return DreamSchema.parse(response.data.data);
    },
    onSuccess: (updatedDream) => {
      // Update cache
      queryClient.setQueryData(dreamKeys.detail(updatedDream.id), updatedDream);
      
      // Invalidate list to update ordering
      queryClient.invalidateQueries({ queryKey: dreamKeys.lists() });
      
      Toast.show({
        type: 'success',
        text1: 'Rüya güncellendi',
      });
    },
    onError: (error: any) => {
      const message = error.response?.data?.message || 'Rüya güncellenemedi';
      Toast.show({
        type: 'error',
        text1: 'Hata',
        text2: message,
      });
    },
  });
}

// Delete dream mutation
export function useDeleteDreamMutation() {
  const queryClient = useQueryClient();
  
  return useMutation({
    mutationFn: async (dreamId: string): Promise<void> => {
      await apiClient.delete(`/dreams/${dreamId}`);
    },
    onSuccess: (_, dreamId) => {
      // Remove from cache
      queryClient.removeQueries({ queryKey: dreamKeys.detail(dreamId) });
      
      // Invalidate lists
      queryClient.invalidateQueries({ queryKey: dreamKeys.lists() });
      
      Toast.show({
        type: 'success',
        text1: 'Rüya silindi',
      });
    },
    onError: (error: any) => {
      const message = error.response?.data?.message || 'Rüya silinemedi';
      Toast.show({
        type: 'error',
        text1: 'Hata',
        text2: message,
      });
    },
  });
}

// Analyze dream mutation
export function useAnalyzeDreamMutation() {
  const queryClient = useQueryClient();
  
  return useMutation({
    mutationFn: async (dreamId: string): Promise<Dream> => {
      const response = await apiClient.post(`/dreams/${dreamId}/analyze`);
      return DreamSchema.parse(response.data.data);
    },
    onSuccess: (analyzedDream) => {
      // Update dream in cache
      queryClient.setQueryData(dreamKeys.detail(analyzedDream.id), analyzedDream);
      
      // Invalidate analysis query specifically
      queryClient.invalidateQueries({ queryKey: dreamKeys.analysis(analyzedDream.id) });
      
      Toast.show({
        type: 'success',
        text1: 'Analiz tamamlandı',
        text2: 'Rüya analiz sonuçları hazır',
      });
    },
    onError: (error: any) => {
      const message = error.response?.data?.message || 'Analiz başarısız';
      Toast.show({
        type: 'error',
        text1: 'Analiz Hatası',
        text2: message,
      });
    },
  });
}