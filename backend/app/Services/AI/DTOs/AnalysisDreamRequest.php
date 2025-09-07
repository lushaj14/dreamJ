<?php

namespace App\Services\AI\DTOs;

class AnalysisDreamRequest
{
    public function __construct(
        public string $dreamContent,
        public ?array $userProfile = null,
        public ?string $previousAnalyses = null,
        public ?array $preferences = null,
        public string $language = 'tr'
    ) {}

    public function toArray(): array
    {
        return [
            'dream_content' => $this->dreamContent,
            'user_profile' => $this->userProfile,
            'previous_analyses' => $this->previousAnalyses,
            'preferences' => $this->preferences,
            'language' => $this->language,
        ];
    }
}