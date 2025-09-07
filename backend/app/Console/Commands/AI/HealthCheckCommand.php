<?php

namespace App\Console\Commands\AI;

use App\Services\AI\Contracts\AiProviderInterface;
use App\Services\AI\CircuitBreaker\CircuitBreakerManager;
use Illuminate\Console\Command;

class HealthCheckCommand extends Command
{
    protected $signature = 'ai:health-check {--provider=} {--detailed}';
    
    protected $description = 'Check the health status of AI providers';

    public function handle(): int
    {
        $provider = $this->option('provider') ?: config('ai.default');
        $detailed = $this->option('detailed');

        $this->info("Checking AI provider health: {$provider}");
        $this->newLine();

        try {
            // Check main provider
            $aiProvider = app(AiProviderInterface::class);
            $this->checkProviderHealth($aiProvider, 'Main Provider');

            // Check circuit breaker status
            $this->checkCircuitBreakerHealth();

            // Run detailed checks if requested
            if ($detailed) {
                $this->runDetailedHealthChecks();
            }

            $this->newLine();
            $this->info('✅ Health check completed successfully');
            
            return 0;

        } catch (\Exception $e) {
            $this->error('❌ Health check failed: ' . $e->getMessage());
            return 1;
        }
    }

    private function checkProviderHealth(AiProviderInterface $provider, string $label): void
    {
        $this->info("🔍 Checking {$label}...");

        // Basic availability check
        $isAvailable = $provider->isAvailable();
        $status = $isAvailable ? '✅ Available' : '❌ Unavailable';
        
        $this->line("   Status: {$status}");
        $this->line("   Provider: {$provider->getName()}");
        
        $models = $provider->getSupportedModels();
        if (!empty($models)) {
            $this->line("   Models: " . implode(', ', array_values($models)));
        }

        if ($isAvailable) {
            $this->testBasicFunctionality($provider);
        }

        $this->newLine();
    }

    private function testBasicFunctionality(AiProviderInterface $provider): void
    {
        try {
            // Test embedding generation with a simple text
            $embeddingRequest = new \App\Services\AI\DTOs\EmbeddingRequest('test');
            $embedding = $provider->generateEmbedding($embeddingRequest);
            
            if (!empty($embedding->embedding)) {
                $this->line("   ✅ Embedding generation: Working");
                $this->line("   📊 Embedding dimensions: " . count($embedding->embedding));
            } else {
                $this->line("   ⚠️  Embedding generation: Empty response");
            }

        } catch (\Exception $e) {
            $this->line("   ❌ Embedding generation: Failed ({$e->getMessage()})");
        }
    }

    private function checkCircuitBreakerHealth(): void
    {
        $this->info("🔍 Checking Circuit Breaker Status...");

        $services = ['openai_analysis', 'anthropic_analysis', 'vertex_analysis'];
        
        foreach ($services as $service) {
            try {
                $circuitBreaker = new CircuitBreakerManager($service);
                $status = $circuitBreaker->getStatus();
                
                $stateIcon = match($status['state']) {
                    'closed' => '✅',
                    'open' => '❌',
                    'half_open' => '⚠️',
                    default => '❓'
                };
                
                $this->line("   {$stateIcon} {$service}: {$status['state']} (failures: {$status['failure_count']})");
                
                if ($status['state'] === 'open') {
                    $this->line("      ⏱️  Time until retry: {$status['time_until_retry']}s");
                }
                
            } catch (\Exception $e) {
                $this->line("   ❌ {$service}: Error checking status");
            }
        }

        $this->newLine();
    }

    private function runDetailedHealthChecks(): void
    {
        $this->info("🔍 Running detailed health checks...");

        // Check configuration
        $this->checkConfiguration();
        
        // Check prompt templates
        $this->checkPromptTemplates();
        
        // Check privacy scrubber
        $this->checkPrivacyComponents();

        $this->newLine();
    }

    private function checkConfiguration(): void
    {
        $this->line("   📋 Configuration Check:");
        
        $provider = config('ai.default');
        $providerConfig = config("ai.providers.{$provider}");
        
        if (empty($providerConfig)) {
            $this->line("     ❌ Provider configuration missing");
            return;
        }

        $apiKey = $providerConfig['api_key'] ?? null;
        if (empty($apiKey) || $apiKey === 'stub_key') {
            $this->line("     ⚠️  Using stub API key (development mode)");
        } else {
            $this->line("     ✅ API key configured");
        }

        $models = $providerConfig['models'] ?? [];
        if (!empty($models)) {
            $this->line("     ✅ Models configured: " . implode(', ', array_keys($models)));
        } else {
            $this->line("     ❌ No models configured");
        }
    }

    private function checkPromptTemplates(): void
    {
        $this->line("   📝 Prompt Templates Check:");

        $templatesPath = config('ai.prompts.templates_path', resource_path('ai/prompts'));
        $requiredTemplates = [
            'analysis.system.txt',
            'analysis.user.txt', 
            'sharecard.system.txt',
            'sharecard.user.txt'
        ];

        foreach ($requiredTemplates as $template) {
            $path = "{$templatesPath}/{$template}";
            if (file_exists($path)) {
                $size = filesize($path);
                $this->line("     ✅ {$template} ({$size} bytes)");
            } else {
                $this->line("     ❌ {$template} missing");
            }
        }
    }

    private function checkPrivacyComponents(): void
    {
        $this->line("   🛡️  Privacy Components Check:");

        try {
            $piiScrubber = app(\App\Services\AI\Privacy\PIIScrubber::class);
            
            // Test PII scrubbing
            $testContent = 'Ahmet Yılmaz ile İstanbul\'da konuştum.';
            $result = $piiScrubber->scrubContent($testContent);
            
            if ($result['has_pii'] && $result['replacement_count'] > 0) {
                $this->line("     ✅ PII scrubbing: Working ({$result['replacement_count']} items detected)");
            } else {
                $this->line("     ⚠️  PII scrubbing: May not be detecting properly");
            }

            // Test content validation
            $validation = $piiScrubber->validateContentSafety($testContent);
            $this->line("     ✅ Content validation: Working (risk: {$validation['risk_level']})");

        } catch (\Exception $e) {
            $this->line("     ❌ Privacy components: Error ({$e->getMessage()})");
        }
    }
}