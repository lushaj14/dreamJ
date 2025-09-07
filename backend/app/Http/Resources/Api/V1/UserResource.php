<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'timezone' => $this->timezone,
            'locale' => $this->locale,
            'preferences' => $this->preferences,
            'profile' => $this->profile,
            'subscription_status' => $this->subscription_status,
            'subscription_ends_at' => $this->subscription_ends_at?->toISOString(),
            'privacy_consents_given' => $this->privacy_consents_given,
            'privacy_consents_at' => $this->privacy_consents_at?->toISOString(),
            'marketing_consents_given' => $this->marketing_consents_given,
            'marketing_consents_at' => $this->marketing_consents_at?->toISOString(),
            'last_active_at' => $this->last_active_at?->toISOString(),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}