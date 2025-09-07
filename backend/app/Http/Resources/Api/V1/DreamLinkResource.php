<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DreamLinkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'linked_dream_id' => $this->linked_dream_id,
            'similarity_score' => $this->similarity_score,
            'similarity_type' => $this->similarity_type,
            'similarity_details' => $this->similarity_details,
            'link_reason' => $this->link_reason,
            'is_verified' => $this->is_verified,
            'created_at' => $this->created_at->toISOString(),
            
            // Relationships
            'linked_dream' => new DreamResource($this->whenLoaded('linkedDream')),
        ];
    }
}