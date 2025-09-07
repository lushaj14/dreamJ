<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DreamAnalysisResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ai_provider' => $this->ai_provider,
            'ai_model' => $this->ai_model,
            'summary' => $this->summary,
            'emotions' => $this->emotions,
            'symbols' => $this->symbols,
            'themes' => $this->themes,
            'probability_map' => $this->probability_map,
            'cautions' => $this->cautions,
            'suggestions' => $this->suggestions,
            'confidence_score' => $this->confidence_score,
            'processing_time_ms' => $this->processing_time_ms,
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
            
            // Computed fields
            'processing_time_seconds' => $this->getProcessingTimeInSeconds(),
            'is_high_confidence' => $this->isHighConfidence(),
            'has_cautions' => $this->hasCautions(),
            'main_emotions' => $this->getMainEmotions(),
            'main_symbols' => $this->getMainSymbols(),
        ];
    }
}