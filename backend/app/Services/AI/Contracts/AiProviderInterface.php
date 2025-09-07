<?php

namespace App\Services\AI\Contracts;

use App\Services\AI\DTOs\AnalysisDreamRequest;
use App\Services\AI\DTOs\DreamAnalysisResponse;
use App\Services\AI\DTOs\GenerateShareCardRequest;
use App\Services\AI\DTOs\ShareCardResponse;
use App\Services\AI\DTOs\EmbeddingRequest;
use App\Services\AI\DTOs\EmbeddingResponse;

interface AiProviderInterface
{
    /**
     * Analyze a dream content and return structured analysis
     */
    public function analyzeDream(AnalysisDreamRequest $request): DreamAnalysisResponse;

    /**
     * Generate a share card for a dream
     */
    public function generateShareCard(GenerateShareCardRequest $request): ShareCardResponse;

    /**
     * Generate embedding for semantic search
     */
    public function generateEmbedding(EmbeddingRequest $request): EmbeddingResponse;

    /**
     * Check if the provider is available
     */
    public function isAvailable(): bool;

    /**
     * Get provider name
     */
    public function getName(): string;

    /**
     * Get supported models
     */
    public function getSupportedModels(): array;
}