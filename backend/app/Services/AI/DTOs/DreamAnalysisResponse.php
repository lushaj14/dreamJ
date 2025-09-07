<?php

namespace App\Services\AI\DTOs;

class DreamAnalysisResponse
{
    public function __construct(
        public string $summary,
        public array $emotions,
        public array $symbols,
        public array $themes,
        public array $probabilityMap,
        public ?array $cautions = null,
        public ?array $suggestions = null,
        public ?array $embedding = null,
        public ?float $confidenceScore = null,
        public ?int $processingTimeMs = null,
        public ?array $rawResponse = null
    ) {}

    public function toArray(): array
    {
        return [
            'summary' => $this->summary,
            'emotions' => $this->emotions,
            'symbols' => $this->symbols,
            'themes' => $this->themes,
            'probability_map' => $this->probabilityMap,
            'cautions' => $this->cautions,
            'suggestions' => $this->suggestions,
            'embedding' => $this->embedding,
            'confidence_score' => $this->confidenceScore,
            'processing_time_ms' => $this->processingTimeMs,
            'raw_response' => $this->rawResponse,
        ];
    }
}