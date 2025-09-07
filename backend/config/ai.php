<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default AI Provider
    |--------------------------------------------------------------------------
    |
    | This option controls the default AI provider that will be used
    | for dream analysis and other AI-powered features.
    |
    */

    'default' => env('AI_PROVIDER', 'openai'),

    /*
    |--------------------------------------------------------------------------
    | AI Providers Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure the AI providers for your application.
    |
    */

    'providers' => [
        'openai' => [
            'driver' => 'openai',
            'api_key' => env('AI_OPENAI_API_KEY'),
            'base_url' => env('AI_OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            'models' => [
                'analysis' => env('AI_OPENAI_ANALYSIS_MODEL', 'gpt-4'),
                'embedding' => env('AI_OPENAI_EMBEDDING_MODEL', 'text-embedding-ada-002'),
                'image' => env('AI_OPENAI_IMAGE_MODEL', 'dall-e-3'),
            ],
            'max_tokens' => env('AI_OPENAI_MAX_TOKENS', 2000),
            'temperature' => env('AI_OPENAI_TEMPERATURE', 0.7),
            'timeout' => env('AI_OPENAI_TIMEOUT', 30),
        ],

        'anthropic' => [
            'driver' => 'anthropic',
            'api_key' => env('AI_ANTHROPIC_API_KEY'),
            'base_url' => env('AI_ANTHROPIC_BASE_URL', 'https://api.anthropic.com'),
            'models' => [
                'analysis' => env('AI_ANTHROPIC_ANALYSIS_MODEL', 'claude-3-sonnet-20240229'),
            ],
            'max_tokens' => env('AI_ANTHROPIC_MAX_TOKENS', 2000),
            'temperature' => env('AI_ANTHROPIC_TEMPERATURE', 0.7),
            'timeout' => env('AI_ANTHROPIC_TIMEOUT', 30),
        ],

        'vertex' => [
            'driver' => 'vertex',
            'project_id' => env('AI_VERTEX_PROJECT_ID'),
            'location' => env('AI_VERTEX_LOCATION', 'us-central1'),
            'credentials_path' => env('AI_VERTEX_CREDENTIALS_PATH'),
            'models' => [
                'analysis' => env('AI_VERTEX_ANALYSIS_MODEL', 'gemini-pro'),
            ],
            'timeout' => env('AI_VERTEX_TIMEOUT', 30),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Circuit Breaker Configuration
    |--------------------------------------------------------------------------
    |
    | Circuit breaker settings to handle AI provider failures gracefully.
    |
    */

    'circuit_breaker' => [
        'failure_threshold' => env('AI_CIRCUIT_BREAKER_FAILURE_THRESHOLD', 5),
        'timeout_threshold' => env('AI_CIRCUIT_BREAKER_TIMEOUT_THRESHOLD', 30), // seconds
        'recovery_timeout' => env('AI_CIRCUIT_BREAKER_RECOVERY_TIMEOUT', 60), // seconds
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Rate limiting configuration for AI API calls.
    |
    */

    'rate_limits' => [
        'requests_per_minute' => env('AI_REQUESTS_PER_MINUTE', 60),
        'requests_per_hour' => env('AI_REQUESTS_PER_HOUR', 1000),
        'burst_limit' => env('AI_BURST_LIMIT', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Content Filtering
    |--------------------------------------------------------------------------
    |
    | Configuration for content filtering and PII scrubbing.
    |
    */

    'content_filtering' => [
        'enable_pii_scrubbing' => env('AI_ENABLE_PII_SCRUBBING', true),
        'max_content_length' => env('AI_MAX_CONTENT_LENGTH', 10000),
        'blocked_patterns' => [
            // Add regex patterns for content that should be blocked
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Embedding Configuration
    |--------------------------------------------------------------------------
    |
    | Settings for vector embeddings used in similarity search.
    |
    */

    'embeddings' => [
        'dimensions' => env('AI_EMBEDDING_DIMENSIONS', 1536), // OpenAI ada-002
        'similarity_threshold' => env('AI_SIMILARITY_THRESHOLD', 0.7),
        'batch_size' => env('AI_EMBEDDING_BATCH_SIZE', 50),
    ],

    /*
    |--------------------------------------------------------------------------
    | Prompt Templates
    |--------------------------------------------------------------------------
    |
    | Configuration for prompt template management.
    |
    */

    'prompts' => [
        'templates_path' => resource_path('ai/prompts'),
        'cache_enabled' => env('AI_CACHE_PROMPTS', true),
        'cache_ttl' => env('AI_CACHE_PROMPTS_TTL', 3600), // 1 hour
    ],
];