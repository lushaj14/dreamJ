<?php

namespace App\Domain\Dreams\Repositories;

use App\Domain\Dreams\Models\Dream;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class DreamRepository implements DreamRepositoryInterface
{
    public function findById(int $id): ?Dream
    {
        return Dream::with(['user', 'analysis'])->find($id);
    }

    public function findByIdForUser(int $id, int $userId): ?Dream
    {
        return Dream::with(['analysis', 'links.linkedDream'])
            ->where('id', $id)
            ->where('user_id', $userId)
            ->first();
    }

    public function create(array $data): Dream
    {
        return Dream::create($data);
    }

    public function update(int $id, array $data): Dream
    {
        $dream = Dream::findOrFail($id);
        $dream->update($data);
        return $dream->fresh();
    }

    public function delete(int $id): bool
    {
        $dream = Dream::findOrFail($id);
        return $dream->delete();
    }

    public function getUserDreams(int $userId, int $page = 1, int $perPage = 15): LengthAwarePaginator
    {
        return Dream::with(['analysis'])
            ->forUser($userId)
            ->orderBy('recorded_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function getUserDreamsByDateRange(int $userId, string $startDate, string $endDate): Collection
    {
        return Dream::forUser($userId)
            ->byDateRange($startDate, $endDate)
            ->orderBy('dream_date', 'desc')
            ->get();
    }

    public function getPublicDreams(int $page = 1, int $perPage = 15): LengthAwarePaginator
    {
        return Dream::with(['user:id,name', 'analysis'])
            ->public()
            ->orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function getSharedDreams(int $page = 1, int $perPage = 15): LengthAwarePaginator
    {
        return Dream::with(['user:id,name', 'analysis'])
            ->shared()
            ->orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function getDreamsPendingAnalysis(int $limit = 100): Collection
    {
        return Dream::pendingAnalysis()
            ->with(['user:id,name,subscription_status'])
            ->orderBy('analysis_requested_at', 'asc')
            ->limit($limit)
            ->get();
    }

    public function getAnalyzedDreamsForUser(int $userId): Collection
    {
        return Dream::forUser($userId)
            ->analyzed()
            ->with(['analysis'])
            ->orderBy('analysis_completed_at', 'desc')
            ->get();
    }

    public function searchUserDreams(int $userId, string $query, array $filters = []): Collection
    {
        $dreams = Dream::forUser($userId)
            ->where('content', 'ILIKE', "%{$query}%");

        if (!empty($filters['tags'])) {
            $dreams->whereJsonContains('tags', $filters['tags']);
        }

        if (!empty($filters['mood_before'])) {
            $dreams->where('mood_before', $filters['mood_before']);
        }

        if (!empty($filters['is_lucid'])) {
            $dreams->where('is_lucid', $filters['is_lucid']);
        }

        if (!empty($filters['is_nightmare'])) {
            $dreams->where('is_nightmare', $filters['is_nightmare']);
        }

        if (!empty($filters['date_from'])) {
            $dreams->where('dream_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $dreams->where('dream_date', '<=', $filters['date_to']);
        }

        return $dreams->orderBy('dream_date', 'desc')->get();
    }

    public function getUserDreamStats(int $userId): array
    {
        return [
            'total_dreams' => Dream::forUser($userId)->count(),
            'analyzed_dreams' => Dream::forUser($userId)->analyzed()->count(),
            'lucid_dreams' => Dream::forUser($userId)->where('is_lucid', true)->count(),
            'nightmares' => Dream::forUser($userId)->where('is_nightmare', true)->count(),
            'recurring_dreams' => Dream::forUser($userId)->where('is_recurring', true)->count(),
            'dreams_this_month' => Dream::forUser($userId)
                ->whereMonth('dream_date', now()->month)
                ->whereYear('dream_date', now()->year)
                ->count(),
            'average_sleep_quality' => Dream::forUser($userId)
                ->whereNotNull('sleep_quality')
                ->avg('sleep_quality'),
            'most_common_tags' => $this->getMostCommonTags($userId),
        ];
    }

    public function markAnalysisRequested(int $dreamId): bool
    {
        return Dream::where('id', $dreamId)->update([
            'analysis_requested' => true,
            'analysis_requested_at' => now(),
        ]);
    }

    public function markAnalysisCompleted(int $dreamId): bool
    {
        return Dream::where('id', $dreamId)->update([
            'analysis_completed' => true,
            'analysis_completed_at' => now(),
        ]);
    }

    private function getMostCommonTags(int $userId, int $limit = 10): array
    {
        $result = DB::select("
            SELECT tag, COUNT(*) as count
            FROM (
                SELECT jsonb_array_elements_text(tags) as tag
                FROM dreams
                WHERE user_id = ? AND tags IS NOT NULL AND deleted_at IS NULL
            ) as dream_tags
            GROUP BY tag
            ORDER BY count DESC
            LIMIT ?
        ", [$userId, $limit]);

        return collect($result)->pluck('count', 'tag')->toArray();
    }
}