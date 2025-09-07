<?php

namespace App\Jobs;

use App\Domain\Analysis\Models\DreamAnalysis;
use App\Domain\Dreams\Models\Dream;
use App\Domain\Auth\Models\User;
use App\Services\AI\Contracts\AiProviderInterface;
use App\Services\AI\DTOs\AnalysisDreamRequest;
use App\Services\AI\Exceptions\AiProviderException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AnalyzeDreamJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 120;

    public function __construct(
        private int $dreamId,
        private int $userId,
        private ?string $aiProvider = null
    ) {
        $this->queue = 'analysis';
    }

    public function handle(AiProviderInterface $aiProvider): void
    {
        $dream = Dream::with('user')->find($this->dreamId);
        
        if (!$dream || $dream->user_id !== $this->userId) {
            Log::warning('Dream analysis job failed: Dream not found or user mismatch', [
                'dream_id' => $this->dreamId,
                'user_id' => $this->userId
            ]);
            return;
        }

        if ($dream->analysis_completed) {
            Log::info('Dream analysis job skipped: Already completed', [
                'dream_id' => $this->dreamId
            ]);
            return;
        }

        try {
            $this->analyzeWithRetry($dream, $aiProvider);
        } catch (\Exception $e) {
            Log::error('Dream analysis job failed', [
                'dream_id' => $this->dreamId,
                'user_id' => $this->userId,
                'error' => $e->getMessage(),
                'attempt' => $this->attempts()
            ]);
            
            if ($this->attempts() >= $this->tries) {
                $this->markAnalysisAsFailed($dream);
            }
            
            throw $e;
        }
    }

    private function analyzeWithRetry(Dream $dream, AiProviderInterface $aiProvider): void
    {
        DB::transaction(function () use ($dream, $aiProvider) {
            // Create analysis request
            $request = new AnalysisDreamRequest(
                dreamContent: $dream->content,
                userProfile: $dream->user->profile,
                language: $dream->user->locale ?? 'tr'
            );

            // Call AI provider
            $response = $aiProvider->analyzeDream($request);

            // Save analysis
            DreamAnalysis::create([
                'dream_id' => $dream->id,
                'user_id' => $dream->user_id,
                'ai_provider' => $aiProvider->getName(),
                'ai_model' => $aiProvider->getSupportedModels()['analysis'] ?? null,
                'summary' => $response->summary,
                'emotions' => $response->emotions,
                'symbols' => $response->symbols,
                'themes' => $response->themes,
                'probability_map' => $response->probabilityMap,
                'cautions' => $response->cautions,
                'suggestions' => $response->suggestions,
                'embedding' => $response->embedding ? json_encode($response->embedding) : null,
                'confidence_score' => $response->confidenceScore,
                'processing_time_ms' => $response->processingTimeMs,
                'raw_response' => $response->rawResponse,
            ]);

            // Mark dream as analyzed
            $dream->markAnalysisCompleted();

            // Dispatch follow-up jobs
            FindSimilarDreamsJob::dispatch($dream->id, $dream->user_id);
            GenerateInsightsJob::dispatch($dream->user_id)->delay(now()->addMinutes(5));

            Log::info('Dream analysis completed successfully', [
                'dream_id' => $dream->id,
                'user_id' => $dream->user_id,
                'provider' => $aiProvider->getName(),
                'confidence_score' => $response->confidenceScore
            ]);
        });
    }

    private function markAnalysisAsFailed(Dream $dream): void
    {
        $dream->update([
            'analysis_requested' => false,
            'analysis_completed' => false,
        ]);

        Log::error('Dream analysis permanently failed', [
            'dream_id' => $dream->id,
            'user_id' => $dream->user_id
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Dream analysis job failed permanently', [
            'dream_id' => $this->dreamId,
            'user_id' => $this->userId,
            'error' => $exception->getMessage(),
        ]);

        // Optionally notify user about failed analysis
        // NotifyAnalysisFailedJob::dispatch($this->userId, $this->dreamId);
    }
}