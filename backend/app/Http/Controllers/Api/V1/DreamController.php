<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Dreams\DTOs\CreateDreamData;
use App\Domain\Dreams\DTOs\UpdateDreamData;
use App\Domain\Dreams\Services\DreamService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Dreams\CreateDreamRequest;
use App\Http\Requests\Api\V1\Dreams\UpdateDreamRequest;
use App\Http\Requests\Api\V1\Dreams\SearchDreamsRequest;
use App\Http\Resources\Api\V1\DreamResource;
use App\Http\Resources\Api\V1\DreamStatsResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DreamController extends Controller
{
    public function __construct(
        private DreamService $dreamService
    ) {
        $this->middleware('auth:sanctum');
    }

    /**
     * Display a listing of user's dreams
     */
    public function index(Request $request): JsonResponse
    {
        $page = $request->get('page', 1);
        $perPage = min($request->get('per_page', 15), 50);

        $dreams = $this->dreamService->getUserDreams(
            $request->user(),
            $page,
            $perPage
        );

        return response()->json([
            'data' => DreamResource::collection($dreams->items()),
            'meta' => [
                'current_page' => $dreams->currentPage(),
                'last_page' => $dreams->lastPage(),
                'per_page' => $dreams->perPage(),
                'total' => $dreams->total(),
            ]
        ]);
    }

    /**
     * Store a new dream
     */
    public function store(CreateDreamRequest $request): JsonResponse
    {
        $dreamData = CreateDreamData::fromArray($request->validated());
        
        $dream = $this->dreamService->createDream($dreamData, $request->user());

        return response()->json([
            'message' => 'Dream created successfully',
            'data' => new DreamResource($dream)
        ], 201);
    }

    /**
     * Display the specified dream
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $dream = $this->dreamService->getDream($id, $request->user());

        if (!$dream) {
            return response()->json([
                'message' => 'Dream not found or access denied'
            ], 404);
        }

        return response()->json([
            'data' => new DreamResource($dream)
        ]);
    }

    /**
     * Update the specified dream
     */
    public function update(UpdateDreamRequest $request, int $id): JsonResponse
    {
        $dreamData = UpdateDreamData::fromArray($request->validated());
        
        $dream = $this->dreamService->updateDream($id, $dreamData, $request->user());

        return response()->json([
            'message' => 'Dream updated successfully',
            'data' => new DreamResource($dream)
        ]);
    }

    /**
     * Remove the specified dream
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->dreamService->deleteDream($id, $request->user());

        return response()->json([
            'message' => 'Dream deleted successfully'
        ]);
    }

    /**
     * Search user's dreams
     */
    public function search(SearchDreamsRequest $request): JsonResponse
    {
        $dreams = $this->dreamService->searchUserDreams(
            $request->user(),
            $request->query,
            $request->getFilters()
        );

        return response()->json([
            'data' => DreamResource::collection($dreams),
            'meta' => [
                'total' => $dreams->count(),
                'query' => $request->query,
                'filters' => $request->getFilters()
            ]
        ]);
    }

    /**
     * Get user's dream statistics
     */
    public function stats(Request $request): JsonResponse
    {
        $stats = $this->dreamService->getUserDreamStats($request->user());

        return response()->json([
            'data' => new DreamStatsResource($stats)
        ]);
    }

    /**
     * Request analysis for a dream
     */
    public function analyze(Request $request, int $id): JsonResponse
    {
        $this->dreamService->requestAnalysis($id, $request->user());

        return response()->json([
            'message' => 'Dream analysis requested successfully. You will be notified when analysis is complete.'
        ]);
    }
}