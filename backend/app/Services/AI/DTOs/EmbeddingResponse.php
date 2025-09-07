<?php

namespace App\Services\AI\DTOs;

class EmbeddingResponse
{
    public function __construct(
        public array $embedding,
        public ?int $tokens = null
    ) {}
}