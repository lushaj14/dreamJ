<?php

namespace App\Providers;

use App\Services\AI\Contracts\AiProviderInterface;
use App\Services\AI\Adapters\OpenAiAdapter;
use App\Services\AI\Adapters\AnthropicAdapter;
use App\Services\AI\Adapters\VertexAdapter;
use App\Services\AI\Templates\PromptTemplateManager;
use App\Services\AI\Parsers\ResponseParser;
use App\Services\AI\Parsers\AnalysisOutputParser;
use App\Services\AI\Parsers\EmbedOutputParser;
use App\Services\AI\Privacy\PIIScrubber;
use App\Services\AI\CircuitBreaker\CircuitBreakerManager;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AIServiceProvider extends ServiceProvider
{
    /**
     * Register AI services
     */
    public function register(): void
    {
        // Register core AI services as singletons
        $this->app->singleton(PromptTemplateManager::class);
        $this->app->singleton(AnalysisOutputParser::class);
        $this->app->singleton(EmbedOutputParser::class);
        $this->app->singleton(PIIScrubber::class);

        // Register the main AI provider based on configuration
        $this->app->singleton(AiProviderInterface::class, function ($app) {
            $provider = config('ai.default', 'openai');
            
            return match($provider) {
                'openai' => new OpenAiAdapter(
                    $app->make(PromptTemplateManager::class),
                    $app->make(ResponseParser::class)
                ),
                'anthropic' => new AnthropicAdapter(
                    $app->make(PromptTemplateManager::class),
                    $app->make(ResponseParser::class)
                ),
                'vertex' => new VertexAdapter(
                    $app->make(PromptTemplateManager::class),
                    $app->make(ResponseParser::class)
                ),
                default => throw new InvalidArgumentException("Unsupported AI provider: {$provider}")
            };
        });

        // Register circuit breaker factory
        $this->app->bind(CircuitBreakerManager::class, function ($app, $parameters) {
            $serviceName = $parameters['service'] ?? 'default_ai_service';
            return new CircuitBreakerManager($serviceName);
        });

        // Register named providers for specific use cases
        $this->app->bind('ai.openai', function ($app) {
            return new OpenAiAdapter(
                $app->make(PromptTemplateManager::class),
                $app->make(ResponseParser::class)
            );
        });

        $this->app->bind('ai.anthropic', function ($app) {
            return new AnthropicAdapter(
                $app->make(PromptTemplateManager::class),
                $app->make(ResponseParser::class)
            );
        });

        $this->app->bind('ai.vertex', function ($app) {
            return new VertexAdapter(
                $app->make(PromptTemplateManager::class),
                $app->make(ResponseParser::class)
            );
        });
    }

    /**
     * Bootstrap AI services
     */
    public function boot(): void
    {
        // Publish AI configuration if needed
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/ai.php' => config_path('ai.php'),
            ], 'ai-config');

            $this->publishes([
                __DIR__.'/../../resources/ai' => resource_path('ai'),
            ], 'ai-prompts');
        }

        // Register console commands for AI management
        if ($this->app->runningInConsole()) {
            $this->commands([
                \App\Console\Commands\AI\HealthCheckCommand::class,
                \App\Console\Commands\AI\CircuitBreakerStatusCommand::class,
                \App\Console\Commands\AI\ValidatePromptsCommand::class,
            ]);
        }
    }

    /**
     * Get the services provided by the provider
     */
    public function provides(): array
    {
        return [
            AiProviderInterface::class,
            PromptTemplateManager::class,
            AnalysisOutputParser::class,
            EmbedOutputParser::class,
            PIIScrubber::class,
            CircuitBreakerManager::class,
            'ai.openai',
            'ai.anthropic',
            'ai.vertex',
        ];
    }
}