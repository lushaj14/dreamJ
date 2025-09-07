import { renderHook, waitFor } from '@testing-library/react-native';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { ReactNode } from 'react';

import { useDreamsList, useDreamMutation } from '@/features/journal/api/queries';
import { apiClient } from '@/api/client';

// Mock the API client
jest.mock('@/api/client');
const mockApiClient = apiClient as jest.Mocked<typeof apiClient>;

// Mock toast
jest.mock('react-native-toast-message', () => ({
  show: jest.fn(),
}));

describe('Dream API Queries', () => {
  let queryClient: QueryClient;

  const createWrapper = ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={queryClient}>
      {children}
    </QueryClientProvider>
  );

  beforeEach(() => {
    queryClient = new QueryClient({
      defaultOptions: {
        queries: { retry: false },
        mutations: { retry: false },
      },
    });
    jest.clearAllMocks();
  });

  describe('useDreamsList', () => {
    it('should fetch dreams successfully', async () => {
      const mockDreams = {
        dreams: [
          {
            id: '1',
            userId: 'user1',
            content: 'Test dream 1',
            recordedAt: '2023-01-01',
            createdAt: '2023-01-01',
            updatedAt: '2023-01-01',
            tags: [],
            isPrivate: false,
          },
          {
            id: '2',
            userId: 'user1',
            content: 'Test dream 2',
            recordedAt: '2023-01-02',
            createdAt: '2023-01-02',
            updatedAt: '2023-01-02',
            tags: ['lucid'],
            isPrivate: false,
          },
        ],
        pagination: {
          page: 1,
          limit: 10,
          totalCount: 2,
          hasMore: false,
        },
      };

      mockApiClient.get.mockResolvedValueOnce({
        data: { data: mockDreams },
      });

      const { result } = renderHook(() => useDreamsList({}), {
        wrapper: createWrapper,
      });

      await waitFor(() => {
        expect(result.current.isSuccess).toBe(true);
      });

      expect(result.current.data).toEqual(mockDreams);
      expect(mockApiClient.get).toHaveBeenCalledWith('/dreams', { 
        params: {} 
      });
    });

    it('should handle API errors', async () => {
      mockApiClient.get.mockRejectedValueOnce(new Error('Network error'));

      const { result } = renderHook(() => useDreamsList({}), {
        wrapper: createWrapper,
      });

      await waitFor(() => {
        expect(result.current.isError).toBe(true);
      });

      expect(result.current.error).toBeTruthy();
    });

    it('should apply filters correctly', async () => {
      const filters = {
        searchText: 'flying',
        hasAnalysis: true,
        themes: ['mystical'],
      };

      mockApiClient.get.mockResolvedValueOnce({
        data: { data: { dreams: [], pagination: {} } },
      });

      renderHook(() => useDreamsList(filters), {
        wrapper: createWrapper,
      });

      await waitFor(() => {
        expect(mockApiClient.get).toHaveBeenCalledWith('/dreams', { 
          params: filters 
        });
      });
    });
  });

  describe('useDreamMutation', () => {
    it('should create dream successfully', async () => {
      const newDream = {
        id: '3',
        userId: 'user1',
        content: 'New dream content',
        recordedAt: '2023-01-03',
        createdAt: '2023-01-03',
        updatedAt: '2023-01-03',
        tags: [],
        isPrivate: false,
      };

      mockApiClient.post.mockResolvedValueOnce({
        data: { data: newDream },
      });

      const { result } = renderHook(() => useDreamMutation(), {
        wrapper: createWrapper,
      });

      const dreamInput = {
        content: 'New dream content',
        tags: [],
        isPrivate: false,
      };

      await waitFor(() => {
        result.current.mutate(dreamInput);
      });

      await waitFor(() => {
        expect(result.current.isSuccess).toBe(true);
      });

      expect(result.current.data).toEqual(newDream);
      expect(mockApiClient.post).toHaveBeenCalledWith('/dreams', dreamInput);
    });

    it('should validate input before sending', async () => {
      const { result } = renderHook(() => useDreamMutation(), {
        wrapper: createWrapper,
      });

      const invalidInput = {
        content: 'Short', // Too short (< 10 characters)
        tags: [],
        isPrivate: false,
      };

      await waitFor(() => {
        result.current.mutate(invalidInput);
      });

      await waitFor(() => {
        expect(result.current.isError).toBe(true);
      });

      // Should not have called API due to validation failure
      expect(mockApiClient.post).not.toHaveBeenCalled();
    });

    it('should handle API errors during creation', async () => {
      mockApiClient.post.mockRejectedValueOnce({
        response: {
          data: { message: 'Server error' },
          status: 500,
        },
      });

      const { result } = renderHook(() => useDreamMutation(), {
        wrapper: createWrapper,
      });

      const dreamInput = {
        content: 'Valid dream content that is long enough',
        tags: [],
        isPrivate: false,
      };

      await waitFor(() => {
        result.current.mutate(dreamInput);
      });

      await waitFor(() => {
        expect(result.current.isError).toBe(true);
      });

      expect(result.current.error).toBeTruthy();
    });

    it('should invalidate queries after successful creation', async () => {
      const newDream = {
        id: '3',
        userId: 'user1',
        content: 'New dream content',
        recordedAt: '2023-01-03',
        createdAt: '2023-01-03',
        updatedAt: '2023-01-03',
        tags: [],
        isPrivate: false,
      };

      mockApiClient.post.mockResolvedValueOnce({
        data: { data: newDream },
      });

      const invalidateQueriesSpy = jest.spyOn(queryClient, 'invalidateQueries');

      const { result } = renderHook(() => useDreamMutation(), {
        wrapper: createWrapper,
      });

      const dreamInput = {
        content: 'New dream content that is long enough',
        tags: [],
        isPrivate: false,
      };

      await waitFor(() => {
        result.current.mutate(dreamInput);
      });

      await waitFor(() => {
        expect(result.current.isSuccess).toBe(true);
      });

      expect(invalidateQueriesSpy).toHaveBeenCalled();
    });
  });
});