<?php

namespace App\Console\Commands\AI;

use App\Services\AI\CircuitBreaker\CircuitBreakerManager;
use Illuminate\Console\Command;

class CircuitBreakerStatusCommand extends Command
{
    protected $signature = 'ai:circuit-status {action?} {service?}';
    
    protected $description = 'View or manage circuit breaker status (actions: status, reset, open)';

    private array $services = [
        'openai_analysis',
        'anthropic_analysis',
        'vertex_analysis',
        'openai_embedding',
        'share_card_generation'
    ];

    public function handle(): int
    {
        $action = $this->argument('action') ?: 'status';
        $service = $this->argument('service');

        return match($action) {
            'status' => $this->showStatus($service),
            'reset' => $this->resetCircuitBreaker($service),
            'open' => $this->openCircuitBreaker($service),
            default => $this->showHelp()
        };
    }

    private function showStatus(?string $service): int
    {
        $this->info('🔌 Circuit Breaker Status');
        $this->newLine();

        $servicesToCheck = $service ? [$service] : $this->services;

        $table = [];
        $overallHealthy = true;

        foreach ($servicesToCheck as $serviceName) {
            try {
                $circuitBreaker = new CircuitBreakerManager($serviceName);
                $status = $circuitBreaker->getStatus();

                $stateIcon = match($status['state']) {
                    'closed' => '✅',
                    'open' => '❌',
                    'half_open' => '⚠️',
                    default => '❓'
                };

                $availability = $status['is_available'] ? 'Available' : 'Unavailable';
                $timeUntilRetry = $status['time_until_retry'] > 0 ? 
                    "{$status['time_until_retry']}s" : 'N/A';

                $table[] = [
                    'Service' => $serviceName,
                    'State' => "{$stateIcon} {$status['state']}",
                    'Failures' => $status['failure_count'],
                    'Threshold' => $status['failure_threshold'],
                    'Availability' => $availability,
                    'Retry In' => $timeUntilRetry
                ];

                if (!$status['is_available']) {
                    $overallHealthy = false;
                }

            } catch (\Exception $e) {
                $table[] = [
                    'Service' => $serviceName,
                    'State' => '❌ Error',
                    'Failures' => 'N/A',
                    'Threshold' => 'N/A',
                    'Availability' => 'Unknown',
                    'Retry In' => 'N/A'
                ];
                $overallHealthy = false;
            }
        }

        $this->table([
            'Service',
            'State', 
            'Failures',
            'Threshold',
            'Availability',
            'Retry In'
        ], $table);

        $this->newLine();
        
        if ($overallHealthy) {
            $this->info('✅ All circuit breakers are healthy');
        } else {
            $this->warn('⚠️  Some circuit breakers are open or in error state');
            $this->newLine();
            $this->info('💡 Use "php artisan ai:circuit-status reset <service>" to reset a circuit breaker');
        }

        return $overallHealthy ? 0 : 1;
    }

    private function resetCircuitBreaker(?string $service): int
    {
        if (!$service) {
            $this->error('❌ Please specify a service to reset');
            $this->info('Available services: ' . implode(', ', $this->services));
            return 1;
        }

        if (!in_array($service, $this->services)) {
            $this->error("❌ Unknown service: {$service}");
            $this->info('Available services: ' . implode(', ', $this->services));
            return 1;
        }

        try {
            $circuitBreaker = new CircuitBreakerManager($service);
            
            // Get status before reset
            $statusBefore = $circuitBreaker->getStatus();
            
            // Reset the circuit breaker
            $circuitBreaker->reset();
            
            // Get status after reset
            $statusAfter = $circuitBreaker->getStatus();

            $this->info("✅ Circuit breaker reset for service: {$service}");
            $this->info("   Before: {$statusBefore['state']} (failures: {$statusBefore['failure_count']})");
            $this->info("   After:  {$statusAfter['state']} (failures: {$statusAfter['failure_count']})");

            return 0;

        } catch (\Exception $e) {
            $this->error("❌ Failed to reset circuit breaker: {$e->getMessage()}");
            return 1;
        }
    }

    private function openCircuitBreaker(?string $service): int
    {
        if (!$service) {
            $this->error('❌ Please specify a service to open');
            return 1;
        }

        $this->warn("⚠️  This will force-open the circuit breaker for: {$service}");
        $this->info('This should only be used for testing or emergency maintenance.');
        
        if (!$this->confirm('Are you sure you want to continue?')) {
            $this->info('Operation cancelled.');
            return 0;
        }

        try {
            // Simulate failures to open the circuit
            $circuitBreaker = new CircuitBreakerManager($service);
            $threshold = config('ai.circuit_breaker.failure_threshold', 5);

            for ($i = 0; $i < $threshold; $i++) {
                try {
                    $circuitBreaker->call(function() {
                        throw new \Exception('Forced failure to open circuit');
                    });
                } catch (\Exception $e) {
                    // Expected failure
                }
            }

            $status = $circuitBreaker->getStatus();
            
            if ($status['state'] === 'open') {
                $this->info("✅ Circuit breaker opened for: {$service}");
                $this->info("   Service will be unavailable for {$status['time_until_retry']} seconds");
            } else {
                $this->warn("⚠️  Circuit breaker state: {$status['state']} (expected: open)");
            }

            return 0;

        } catch (\Exception $e) {
            $this->error("❌ Failed to open circuit breaker: {$e->getMessage()}");
            return 1;
        }
    }

    private function showHelp(): int
    {
        $this->info('🔌 Circuit Breaker Management');
        $this->newLine();
        
        $this->info('Available actions:');
        $this->info('  status [service]  - Show circuit breaker status (default)');
        $this->info('  reset <service>   - Reset a circuit breaker');
        $this->info('  open <service>    - Force open a circuit breaker (testing only)');
        $this->newLine();
        
        $this->info('Available services:');
        foreach ($this->services as $service) {
            $this->info("  - {$service}");
        }
        $this->newLine();
        
        $this->info('Examples:');
        $this->info('  php artisan ai:circuit-status');
        $this->info('  php artisan ai:circuit-status status openai_analysis');
        $this->info('  php artisan ai:circuit-status reset openai_analysis');

        return 0;
    }
}