<?php

namespace App\Domain\Dreams\Services;

use App\Domain\Analysis\Events\DreamAnalysisRequested;
use App\Domain\Auth\Models\User;
use App\Domain\Dreams\DTOs\CreateDreamData;
use App\Domain\Dreams\DTOs\UpdateDreamData;
use App\Domain\Dreams\Models\Dream;
use App\Domain\Dreams\Repositories\DreamRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DreamService
{
    public function __construct(
        private DreamRepositoryInterface $dreamRepository
    ) {}

    public function createDream(CreateDreamData $data, User $user): Dream
    {
        return DB::transaction(function () use ($data, $user) {
            $dream = $this->dreamRepository->create([
                'user_id' => $user->id,
                'content' => $data->content,
                'mood_before' => $data->moodBefore,
                'mood_after' => $data->moodAfter,
                'sleep_quality' => $data->sleepQuality,
                'tags' => $data->tags,
                'is_lucid' => $data->isLucid,
                'is_nightmare' => $data->isNightmare,
                'is_recurring' => $data->isRecurring,
                'recorded_at' => $data->recordedAt ?? now(),
                'dream_date' => $data->dreamDate,
                'privacy_level' => $data->privacyLevel ?? 'private',
            ]);

            // Auto-request analysis for premium users
            if ($user->subscription_status === 'premium' && $data->requestAnalysis) {
                $this->requestAnalysis($dream->id, $user);
            }

            return $dream;
        });
    }

    public function updateDream(int $dreamId, UpdateDreamData $data, User $user): Dream
    {
        $dream = $this->dreamRepository->findByIdForUser($dreamId, $user->id);

        if (!$dream) {
            throw ValidationException::withMessages([
                'dream' => ['Dream not found or you do not have permission to update it.']
            ]);
        }

        return $this->dreamRepository->update($dreamId, $data->toArray());
    }

    public function deleteDream(int $dreamId, User $user): bool
    {
        $dream = $this->dreamRepository->findByIdForUser($dreamId, $user->id);

        if (!$dream) {
            throw ValidationException::withMessages([
                'dream' => ['Dream not found or you do not have permission to delete it.']
            ]);
        }

        return $this->dreamRepository->delete($dreamId);
    }

    public function getDream(int $dreamId, ?User $user = null): ?Dream
    {
        $dream = $this->dreamRepository->findById($dreamId);

        if (!$dream || !$dream->canBeViewedBy($user)) {
            return null;
        }

        return $dream;
    }

    public function getUserDreams(User $user, int $page = 1, int $perPage = 15): LengthAwarePaginator
    {
        return $this->dreamRepository->getUserDreams($user->id, $page, $perPage);
    }

    public function getUserDreamStats(User $user): array
    {
        return $this->dreamRepository->getUserDreamStats($user->id);
    }

    public function searchUserDreams(User $user, string $query, array $filters = []): Collection
    {
        if (strlen(trim($query)) < 2) {
            throw ValidationException::withMessages([
                'query' => ['Search query must be at least 2 characters long.']
            ]);
        }

        return $this->dreamRepository->searchUserDreams($user->id, $query, $filters);
    }

    public function requestAnalysis(int $dreamId, User $user): bool
    {
        $dream = $this->dreamRepository->findByIdForUser($dreamId, $user->id);

        if (!$dream) {
            throw ValidationException::withMessages([
                'dream' => ['Dream not found or you do not have permission to analyze it.']
            ]);
        }

        if ($dream->analysis_requested && !$dream->analysis_completed) {
            throw ValidationException::withMessages([
                'analysis' => ['Analysis is already in progress for this dream.']
            ]);
        }

        if ($dream->analysis_completed) {
            throw ValidationException::withMessages([
                'analysis' => ['This dream has already been analyzed.']
            ]);
        }

        // Check user's subscription status
        if ($user->subscription_status === 'free') {
            // Check if user has used their free analysis quota
            $monthlyAnalysisCount = $this->getMonthlyAnalysisCount($user);
            if ($monthlyAnalysisCount >= 3) { // Free users get 3 analyses per month
                throw ValidationException::withMessages([
                    'quota' => ['You have reached your monthly analysis limit. Please upgrade to premium.']
                ]);
            }
        }

        return DB::transaction(function () use ($dream, $user) {
            $this->dreamRepository->markAnalysisRequested($dream->id);
            
            // Dispatch event to trigger analysis job
            DreamAnalysisRequested::dispatch($dream, $user);
            
            return true;
        });
    }

    public function getPublicDreams(int $page = 1, int $perPage = 15): LengthAwarePaginator
    {
        return $this->dreamRepository->getPublicDreams($page, $perPage);
    }

    public function getSharedDreams(int $page = 1, int $perPage = 15): LengthAwarePaginator
    {
        return $this->dreamRepository->getSharedDreams($page, $perPage);
    }

    public function getUserDreamsByDateRange(User $user, string $startDate, string $endDate): Collection
    {
        return $this->dreamRepository->getUserDreamsByDateRange($user->id, $startDate, $endDate);
    }

    private function getMonthlyAnalysisCount(User $user): int
    {
        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();

        return Dream::forUser($user->id)
            ->where('analysis_requested', true)
            ->whereBetween('analysis_requested_at', [$startOfMonth, $endOfMonth])
            ->count();
    }
}