<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DreamStatsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'total_dreams' => $this->resource['total_dreams'] ?? 0,
            'analyzed_dreams' => $this->resource['analyzed_dreams'] ?? 0,
            'lucid_dreams' => $this->resource['lucid_dreams'] ?? 0,
            'nightmares' => $this->resource['nightmares'] ?? 0,
            'recurring_dreams' => $this->resource['recurring_dreams'] ?? 0,
            'dreams_this_month' => $this->resource['dreams_this_month'] ?? 0,
            'average_sleep_quality' => round($this->resource['average_sleep_quality'] ?? 0, 1),
            'most_common_tags' => $this->resource['most_common_tags'] ?? [],
            
            // Computed percentages
            'analysis_completion_rate' => $this->getAnalysisCompletionRate(),
            'lucid_dream_percentage' => $this->getLucidDreamPercentage(),
            'nightmare_percentage' => $this->getNightmarePercentage(),
        ];
    }

    private function getAnalysisCompletionRate(): float
    {
        $total = $this->resource['total_dreams'] ?? 0;
        $analyzed = $this->resource['analyzed_dreams'] ?? 0;
        
        return $total > 0 ? round(($analyzed / $total) * 100, 1) : 0.0;
    }

    private function getLucidDreamPercentage(): float
    {
        $total = $this->resource['total_dreams'] ?? 0;
        $lucid = $this->resource['lucid_dreams'] ?? 0;
        
        return $total > 0 ? round(($lucid / $total) * 100, 1) : 0.0;
    }

    private function getNightmarePercentage(): float
    {
        $total = $this->resource['total_dreams'] ?? 0;
        $nightmares = $this->resource['nightmares'] ?? 0;
        
        return $total > 0 ? round(($nightmares / $total) * 100, 1) : 0.0;
    }
}