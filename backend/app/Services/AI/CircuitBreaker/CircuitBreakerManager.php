<?php

namespace App\Services\AI\CircuitBreaker;

use App\Services\AI\Exceptions\CircuitBreakerException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CircuitBreakerManager
{
    private const STATE_CLOSED = 'closed';
    private const STATE_OPEN = 'open'; 
    private const STATE_HALF_OPEN = 'half_open';

    private string $serviceName;
    private int $failureThreshold;
    private int $timeoutThreshold;
    private int $recoveryTimeout;

    public function __construct(string $serviceName)
    {
        $this->serviceName = $serviceName;
        $this->failureThreshold = config('ai.circuit_breaker.failure_threshold', 5);
        $this->timeoutThreshold = config('ai.circuit_breaker.timeout_threshold', 30);
        $this->recoveryTimeout = config('ai.circuit_breaker.recovery_timeout', 60);
    }

    public function call(callable $service, array $fallbackData = null)
    {
        $state = $this->getCurrentState();

        switch ($state) {
            case self::STATE_OPEN:
                if ($this->shouldAttemptReset()) {
                    $this->setState(self::STATE_HALF_OPEN);
                    return $this->executeWithMonitoring($service, $fallbackData);
                } else {
                    return $this->handleOpenCircuit($fallbackData);
                }

            case self::STATE_HALF_OPEN:
                return $this->executeWithMonitoring($service, $fallbackData);

            case self::STATE_CLOSED:
            default:
                return $this->executeWithMonitoring($service, $fallbackData);
        }
    }

    private function executeWithMonitoring(callable $service, ?array $fallbackData = null)
    {
        $startTime = microtime(true);

        try {
            $result = $service();
            $executionTime = (microtime(true) - $startTime) * 1000; // Convert to milliseconds

            // Check for timeout
            if ($executionTime > $this->timeoutThreshold * 1000) {
                $this->recordFailure('timeout');
                throw new CircuitBreakerException(
                    "Service timeout: {$executionTime}ms > {$this->timeoutThreshold}s"
                );
            }

            // Success - reset failure count if we were in half-open state
            if ($this->getCurrentState() === self::STATE_HALF_OPEN) {
                $this->setState(self::STATE_CLOSED);
                $this->resetFailureCount();
                Log::info('Circuit breaker closed after successful call', [
                    'service' => $this->serviceName,
                    'execution_time_ms' => $executionTime
                ]);
            } else {
                $this->resetFailureCount();
            }

            return $result;

        } catch (\Exception $e) {
            $this->recordFailure('exception', $e->getMessage());
            
            // Check if we should open the circuit
            if ($this->shouldOpenCircuit()) {
                $this->setState(self::STATE_OPEN);
                $this->recordCircuitOpened();
            }

            // Return fallback data if available, otherwise re-throw
            if ($fallbackData !== null) {
                Log::warning('Circuit breaker returning fallback data', [
                    'service' => $this->serviceName,
                    'error' => $e->getMessage()
                ]);
                return $fallbackData;
            }

            throw $e;
        }
    }

    private function getCurrentState(): string
    {
        return Cache::get($this->getStateKey(), self::STATE_CLOSED);
    }

    private function setState(string $state): void
    {
        Cache::put($this->getStateKey(), $state, now()->addMinutes(60));
        
        if ($state === self::STATE_OPEN) {
            Cache::put($this->getOpenTimeKey(), time(), now()->addMinutes(60));
        }
    }

    private function recordFailure(string $type, string $details = ''): void
    {
        $failures = $this->getFailureCount() + 1;
        Cache::put($this->getFailureKey(), $failures, now()->addMinutes(60));

        Log::warning('Circuit breaker recorded failure', [
            'service' => $this->serviceName,
            'failure_type' => $type,
            'failure_count' => $failures,
            'threshold' => $this->failureThreshold,
            'details' => $details
        ]);
    }

    private function getFailureCount(): int
    {
        return Cache::get($this->getFailureKey(), 0);
    }

    private function resetFailureCount(): void
    {
        Cache::forget($this->getFailureKey());
    }

    private function shouldOpenCircuit(): bool
    {
        return $this->getFailureCount() >= $this->failureThreshold;
    }

    private function shouldAttemptReset(): bool
    {
        $openTime = Cache::get($this->getOpenTimeKey(), 0);
        $currentTime = time();
        
        return ($currentTime - $openTime) >= $this->recoveryTimeout;
    }

    private function handleOpenCircuit(?array $fallbackData = null)
    {
        $message = "Circuit breaker is OPEN for service: {$this->serviceName}";
        
        Log::warning($message, [
            'service' => $this->serviceName,
            'failure_count' => $this->getFailureCount(),
            'time_until_retry' => $this->getTimeUntilRetry()
        ]);

        if ($fallbackData !== null) {
            Log::info('Circuit breaker returning fallback data for open circuit', [
                'service' => $this->serviceName
            ]);
            return $fallbackData;
        }

        throw new CircuitBreakerException($message);
    }

    private function recordCircuitOpened(): void
    {
        Log::error('Circuit breaker opened', [
            'service' => $this->serviceName,
            'failure_count' => $this->getFailureCount(),
            'failure_threshold' => $this->failureThreshold,
            'recovery_timeout_seconds' => $this->recoveryTimeout
        ]);
    }

    private function getTimeUntilRetry(): int
    {
        $openTime = Cache::get($this->getOpenTimeKey(), 0);
        $currentTime = time();
        
        return max(0, $this->recoveryTimeout - ($currentTime - $openTime));
    }

    public function getStatus(): array
    {
        return [
            'service' => $this->serviceName,
            'state' => $this->getCurrentState(),
            'failure_count' => $this->getFailureCount(),
            'failure_threshold' => $this->failureThreshold,
            'time_until_retry' => $this->getTimeUntilRetry(),
            'is_available' => $this->getCurrentState() !== self::STATE_OPEN,
        ];
    }

    public function reset(): void
    {
        Cache::forget($this->getStateKey());
        Cache::forget($this->getFailureKey());
        Cache::forget($this->getOpenTimeKey());
        
        Log::info('Circuit breaker manually reset', [
            'service' => $this->serviceName
        ]);
    }

    private function getStateKey(): string
    {
        return "circuit_breaker:state:{$this->serviceName}";
    }

    private function getFailureKey(): string
    {
        return "circuit_breaker:failures:{$this->serviceName}";
    }

    private function getOpenTimeKey(): string
    {
        return "circuit_breaker:open_time:{$this->serviceName}";
    }

    /**
     * Create a fallback response for dream analysis
     */
    public static function createAnalysisFallback(): array
    {
        return [
            'summary' => 'Rüya analizi şu anda mevcut değil. Lütfen daha sonra tekrar deneyin.',
            'emotions' => [
                ['emotion' => 'belirsiz', 'score' => 0.5]
            ],
            'symbols' => [
                [
                    'symbol' => 'beklemede',
                    'interpretation' => 'Analiz servisi geçici olarak erişilemez durumda.',
                    'confidence' => 0.3
                ]
            ],
            'themes' => ['sistem bakımı', 'geçici durum'],
            'probability_map' => [
                'service_available' => 0.0,
                'retry_recommended' => 1.0
            ],
            'cautions' => [
                'Bu otomatik yanıttır. Gerçek analiz için lütfen daha sonra tekrar deneyin.'
            ],
            'suggestions' => [
                'Birkaç dakika sonra tekrar deneyin.',
                'Rüyanızı kaydetmeye devam edebilirsiniz.'
            ],
            'confidence_score' => 0.1,
            'fallback' => true
        ];
    }

    /**
     * Create a fallback response for share cards
     */
    public static function createShareCardFallback(): array
    {
        return [
            'title' => 'Rüya Kartı',
            'description' => 'Rüya kartı oluşturma geçici olarak kullanılamıyor.',
            'image_prompt' => 'A simple, calming abstract background with soft colors',
            'card_data' => [
                'template' => 'minimal',
                'main_emotion' => 'sabır',
                'key_symbol' => 'beklemek',
                'insight' => 'Her şeyin bir zamanlaması var. 🌙',
                'color_palette' => ['#6B73FF', '#9B59B6', '#E8EAF6'],
                'typography' => 'clean',
                'layout' => 'centered'
            ],
            'fallback' => true
        ];
    }
}