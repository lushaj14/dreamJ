<?php

namespace App\Services\AI\DTOs;

class EmbeddingRequest
{
    public function __construct(
        public string $text,
        public ?string $model = null
    ) {}
}