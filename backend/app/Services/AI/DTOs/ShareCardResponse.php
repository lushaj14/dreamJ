<?php

namespace App\Services\AI\DTOs;

class ShareCardResponse
{
    public function __construct(
        public string $title,
        public string $description,
        public ?string $imagePrompt = null,
        public ?array $cardData = null
    ) {}
}