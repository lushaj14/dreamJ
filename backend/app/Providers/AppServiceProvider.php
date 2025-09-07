<?php

namespace App\Providers;

use App\Domain\Dreams\Repositories\DreamRepository;
use App\Domain\Dreams\Repositories\DreamRepositoryInterface;
use App\Services\AI\Adapters\OpenAiAdapter;
use App\Services\AI\Contracts\AiProviderInterface;
use App\Services\AI\Parsers\ResponseParser;
use App\Services\AI\Templates\PromptTemplateManager;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Repository bindings
        $this->app->bind(DreamRepositoryInterface::class, DreamRepository::class);

        // AI Service bindings
        $this->app->singleton(PromptTemplateManager::class);
        $this->app->singleton(ResponseParser::class);
        
        // AI Provider binding based on configuration
        $this->app->bind(AiProviderInterface::class, function ($app) {
            $provider = config('ai.default', 'openai');
            
            return match ($provider) {
                'openai' => $app->make(OpenAiAdapter::class),
                'anthropic' => $app->make(AnthropicAdapter::class),
                'vertex' => $app->make(VertexAdapter::class),
                default => $app->make(OpenAiAdapter::class),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Set default string length for database compatibility
        Schema::defaultStringLength(191);

        // Load custom validation rules
        $this->loadCustomValidationRules();

        // Register custom macros
        $this->registerMacros();
    }

    /**
     * Load custom validation rules
     */
    private function loadCustomValidationRules(): void
    {
        // Custom validation rule for dream content
        \Validator::extend('dream_content_quality', function ($attribute, $value, $parameters, $validator) {
            // Check if content has minimum quality (not just repeated characters, etc.)
            if (str_repeat(substr($value, 0, 1), strlen($value)) === $value) {
                return false; // All same character
            }
            
            $words = str_word_count($value);
            return $words >= 5; // At least 5 words
        });

        \Validator::replacer('dream_content_quality', function ($message, $attribute, $rule, $parameters) {
            return 'The dream content must be meaningful and contain at least 5 words.';
        });

        // Custom validation for timezone
        \Validator::extend('valid_timezone', function ($attribute, $value, $parameters, $validator) {
            return in_array($value, timezone_identifiers_list());
        });

        \Validator::replacer('valid_timezone', function ($message, $attribute, $rule, $parameters) {
            return 'The selected timezone is invalid.';
        });
    }

    /**
     * Register custom macros
     */
    private function registerMacros(): void
    {
        // Response macro for consistent API responses
        \Response::macro('apiSuccess', function ($data = null, $message = 'Success', $statusCode = 200) {
            $response = ['message' => $message];
            
            if ($data !== null) {
                $response['data'] = $data;
            }
            
            return response()->json($response, $statusCode);
        });

        \Response::macro('apiError', function ($message = 'Error', $errors = null, $statusCode = 400) {
            $response = ['message' => $message];
            
            if ($errors !== null) {
                $response['errors'] = $errors;
            }
            
            return response()->json($response, $statusCode);
        });

        // Collection macro for dream statistics
        \Illuminate\Support\Collection::macro('dreamStats', function () {
            return [
                'total' => $this->count(),
                'lucid_count' => $this->where('is_lucid', true)->count(),
                'nightmare_count' => $this->where('is_nightmare', true)->count(),
                'avg_sleep_quality' => $this->whereNotNull('sleep_quality')->avg('sleep_quality'),
                'mood_distribution' => $this->whereNotNull('mood_after')->countBy('mood_after')->toArray(),
            ];
        });
    }
}