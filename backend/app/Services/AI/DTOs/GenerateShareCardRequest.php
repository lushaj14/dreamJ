<?php

namespace App\Services\AI\DTOs;

class GenerateShareCardRequest
{
    public function __construct(
        public string $dreamSummary,
        public array $analysisData,
        public string $templateStyle = 'default',
        public string $language = 'tr'
    ) {}
}