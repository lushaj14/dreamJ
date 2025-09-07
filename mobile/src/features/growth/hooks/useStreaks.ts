import { useState, useEffect, useCallback } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { GrowthApiClient } from '../api/growthApi';
import { UserStreak, GamificationStatus, UseStreaksReturn } from '../types';
import { useAuth } from '../../../shared/hooks/useAuth';
import { showErrorToast, showSuccessToast } from '../../../shared/utils/toast';

/**
 * Hook for managing user streaks and gamification
 */
export const useStreaks = (): UseStreaksReturn => {
  const { user } = useAuth();
  const queryClient = useQueryClient();
  const [lastEventTime, setLastEventTime] = useState<Date>(new Date());

  // Query for gamification status (includes streaks, badges, points)
  const {
    data: gamificationStatus,
    isLoading,
    error,
    refetch,
  } = useQuery<GamificationStatus>({
    queryKey: ['gamification-status', user?.id],
    queryFn: GrowthApiClient.getGamificationStatus,
    enabled: !!user,
    staleTime: 1000 * 60 * 5, // 5 minutes
    retry: 2,
  });

  // Mutation for tracking gamification events
  const updateStreakMutation = useMutation({
    mutationFn: async ({ eventType, eventData }: { 
      eventType: string; 
      eventData?: Record<string, unknown> 
    }) => {
      await GrowthApiClient.trackGamificationEvent({
        eventType: eventType as any,
        eventData,
        occurredAt: new Date().toISOString(),
      });
    },
    onSuccess: (_, variables) => {
      // Refresh gamification status
      queryClient.invalidateQueries({ queryKey: ['gamification-status'] });
      
      // Track analytics
      GrowthApiClient.trackGrowthEvent('streak_event_tracked', {
        eventType: variables.eventType,
        userId: user?.id,
      });
      
      // Show success message for milestone events
      if (['dream_recorded', 'dream_analyzed'].includes(variables.eventType)) {
        setTimeout(() => {
          refetch().then((result) => {
            const newStatus = result.data;
            if (newStatus) {
              checkForStreakMilestones(newStatus.streaks);
            }
          });
        }, 1000); // Delay to allow backend processing
      }
      
      setLastEventTime(new Date());
    },
    onError: (error) => {
      console.error('Failed to update streak:', error);
      showErrorToast('Seri güncellenirken bir hata oluştu');
    },
  });

  // Check for streak milestones and show notifications
  const checkForStreakMilestones = useCallback((streaks: UserStreak[]) => {
    const dreamStreak = streaks.find(s => s.streakType === 'dream_recording');
    if (dreamStreak?.currentStreak) {
      const milestones = [3, 7, 14, 21, 30, 50, 100];
      if (milestones.includes(dreamStreak.currentStreak)) {
        showSuccessToast(`🔥 ${dreamStreak.currentStreak} günlük rüya serisi! Harika!`);
      }
    }
  }, []);

  // Automatic streak tracking for dream-related events
  useEffect(() => {
    const handleAppStateChange = (state: string) => {
      if (state === 'active' && user) {
        // Check if user returned after a day and might have broken streaks
        const hoursSinceLastEvent = (Date.now() - lastEventTime.getTime()) / (1000 * 60 * 60);
        if (hoursSinceLastEvent > 24) {
          refetch();
        }
      }
    };

    // This would integrate with React Native's AppState
    // AppState.addEventListener('change', handleAppStateChange);
    
    // return () => {
    //   AppState.removeEventListener('change', handleAppStateChange);
    // };
  }, [user, lastEventTime, refetch]);

  // Auto-refresh streaks daily
  useEffect(() => {
    if (!user) return;

    const checkStreaksDaily = () => {
      const now = new Date();
      const tomorrow = new Date(now);
      tomorrow.setDate(tomorrow.getDate() + 1);
      tomorrow.setHours(0, 1, 0, 0); // 12:01 AM next day

      const msUntilTomorrow = tomorrow.getTime() - now.getTime();

      const timeoutId = setTimeout(() => {
        refetch();
        
        // Set up recurring daily check
        const intervalId = setInterval(() => {
          refetch();
        }, 24 * 60 * 60 * 1000); // 24 hours

        return () => clearInterval(intervalId);
      }, msUntilTomorrow);

      return () => clearTimeout(timeoutId);
    };

    return checkStreaksDaily();
  }, [user, refetch]);

  const updateStreak = useCallback(async (eventType: string, eventData?: Record<string, unknown>) => {
    if (!user) {
      throw new Error('User must be authenticated to update streaks');
    }

    return updateStreakMutation.mutateAsync({ eventType, eventData });
  }, [user, updateStreakMutation]);

  const refreshStreaks = useCallback(async () => {
    const result = await refetch();
    return result.data;
  }, [refetch]);

  // Get streak status for today
  const getStreakStatusForType = useCallback((streakType: UserStreak['streakType']) => {
    const streak = gamificationStatus?.streaks.find(s => s.streakType === streakType);
    return streak?.todayStatus || {
      status: 'broken' as const,
      currentStreak: 0,
      canExtend: false,
    };
  }, [gamificationStatus]);

  // Check if user can extend streak today
  const canExtendStreak = useCallback((streakType: UserStreak['streakType']) => {
    const status = getStreakStatusForType(streakType);
    return status.canExtend;
  }, [getStreakStatusForType]);

  // Get next milestone for a streak type
  const getNextMilestone = useCallback((streakType: UserStreak['streakType']) => {
    const streak = gamificationStatus?.streaks.find(s => s.streakType === streakType);
    if (!streak) return null;

    const milestones = [3, 7, 14, 21, 30, 50, 100, 365];
    return milestones.find(m => m > streak.currentStreak) || null;
  }, [gamificationStatus]);

  // Calculate progress to next milestone
  const getMilestoneProgress = useCallback((streakType: UserStreak['streakType']) => {
    const streak = gamificationStatus?.streaks.find(s => s.streakType === streakType);
    const nextMilestone = getNextMilestone(streakType);
    
    if (!streak || !nextMilestone) return 0;
    
    const previousMilestone = [0, 3, 7, 14, 21, 30, 50, 100].find(
      (m, index, arr) => arr[index + 1] === nextMilestone
    ) || 0;
    
    const progress = (streak.currentStreak - previousMilestone) / (nextMilestone - previousMilestone);
    return Math.max(0, Math.min(1, progress));
  }, [gamificationStatus, getNextMilestone]);

  return {
    streaks: gamificationStatus?.streaks || [],
    isLoading: isLoading || updateStreakMutation.isPending,
    error: error as Error | null,
    updateStreak,
    refreshStreaks,
    // Additional helper methods
    getStreakStatusForType,
    canExtendStreak,
    getNextMilestone,
    getMilestoneProgress,
    // Current gamification status (includes badges and points)
    gamificationStatus,
  };
};