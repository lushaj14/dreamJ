<?php

namespace App\Domain\Dreams\Repositories;

use App\Domain\Dreams\Models\Dream;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface DreamRepositoryInterface
{
    public function findById(int $id): ?Dream;

    public function findByIdForUser(int $id, int $userId): ?Dream;

    public function create(array $data): Dream;

    public function update(int $id, array $data): Dream;

    public function delete(int $id): bool;

    public function getUserDreams(int $userId, int $page = 1, int $perPage = 15): LengthAwarePaginator;

    public function getUserDreamsByDateRange(int $userId, string $startDate, string $endDate): Collection;

    public function getPublicDreams(int $page = 1, int $perPage = 15): LengthAwarePaginator;

    public function getSharedDreams(int $page = 1, int $perPage = 15): LengthAwarePaginator;

    public function getDreamsPendingAnalysis(int $limit = 100): Collection;

    public function getAnalyzedDreamsForUser(int $userId): Collection;

    public function searchUserDreams(int $userId, string $query, array $filters = []): Collection;

    public function getUserDreamStats(int $userId): array;

    public function markAnalysisRequested(int $dreamId): bool;

    public function markAnalysisCompleted(int $dreamId): bool;
}