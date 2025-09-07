<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DreamResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'content' => $this->content,
            'mood_before' => $this->mood_before,
            'mood_after' => $this->mood_after,
            'sleep_quality' => $this->sleep_quality,
            'tags' => $this->tags,
            'is_lucid' => $this->is_lucid,
            'is_nightmare' => $this->is_nightmare,
            'is_recurring' => $this->is_recurring,
            'privacy_level' => $this->privacy_level,
            'analysis_requested' => $this->analysis_requested,
            'analysis_completed' => $this->analysis_completed,
            'analysis_requested_at' => $this->analysis_requested_at?->toISOString(),
            'analysis_completed_at' => $this->analysis_completed_at?->toISOString(),
            'recorded_at' => $this->recorded_at->toISOString(),
            'dream_date' => $this->dream_date->format('Y-m-d'),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
            
            // Relationships
            'user' => new UserResource($this->whenLoaded('user')),
            'analysis' => new DreamAnalysisResource($this->whenLoaded('analysis')),
            'links' => DreamLinkResource::collection($this->whenLoaded('links')),
        ];
    }
}