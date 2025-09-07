<?php

namespace App\Jobs;

use App\Domain\Dreams\Models\Dream;
use App\Domain\Dreams\Models\DreamLink;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FindSimilarDreamsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 60;

    public function __construct(
        private int $dreamId,
        private int $userId
    ) {
        $this->queue = 'similarity';
    }

    public function handle(): void
    {
        $dream = Dream::with('analysis')->find($this->dreamId);
        
        if (!$dream || $dream->user_id !== $this->userId || !$dream->analysis) {
            return;
        }

        $embedding = json_decode($dream->analysis->embedding, true);
        if (!$embedding) {
            Log::warning('No embedding found for dream similarity search', [
                'dream_id' => $this->dreamId
            ]);
            return;
        }

        $this->findSimilarDreamsWithEmbedding($dream, $embedding);
        $this->findSimilarDreamsWithContent($dream);
    }

    private function findSimilarDreamsWithEmbedding(Dream $dream, array $embedding): void
    {
        // For development, we'll create mock similarity calculations
        // In production, this would use pgvector for actual similarity search
        
        $similarDreams = Dream::with('analysis')
            ->where('user_id', $this->userId)
            ->where('id', '!=', $this->dreamId)
            ->whereHas('analysis', function ($query) {
                $query->whereNotNull('embedding');
            })
            ->limit(10)
            ->get();

        foreach ($similarDreams as $similarDream) {
            $similarEmbedding = json_decode($similarDream->analysis->embedding, true);
            if (!$similarEmbedding) continue;

            // Mock similarity calculation (in production, use actual cosine similarity)
            $similarity = $this->calculateMockSimilarity($embedding, $similarEmbedding);
            
            if ($similarity >= 0.7) {
                $this->createDreamLink(
                    $dream,
                    $similarDream,
                    $similarity,
                    'semantic',
                    ['embedding_similarity' => $similarity]
                );
            }
        }
    }

    private function findSimilarDreamsWithContent(Dream $dream): void
    {
        // Find dreams with similar themes or symbols
        $themes = $dream->analysis->themes ?? [];
        $symbols = collect($dream->analysis->symbols ?? [])->pluck('symbol')->toArray();

        if (empty($themes) && empty($symbols)) {
            return;
        }

        $similarDreams = Dream::with('analysis')
            ->where('user_id', $this->userId)
            ->where('id', '!=', $this->dreamId)
            ->whereHas('analysis', function ($query) use ($themes, $symbols) {
                foreach ($themes as $theme) {
                    $query->orWhereJsonContains('themes', $theme);
                }
                foreach ($symbols as $symbol) {
                    $query->orWhereJsonContains('symbols', ['symbol' => $symbol]);
                }
            })
            ->limit(5)
            ->get();

        foreach ($similarDreams as $similarDream) {
            $similarity = $this->calculateThematicSimilarity($dream, $similarDream);
            
            if ($similarity >= 0.6) {
                $this->createDreamLink(
                    $dream,
                    $similarDream,
                    $similarity,
                    'thematic',
                    ['shared_themes' => array_intersect($themes, $similarDream->analysis->themes ?? [])]
                );
            }
        }
    }

    private function calculateMockSimilarity(array $embedding1, array $embedding2): float
    {
        // Mock similarity - in production use actual cosine similarity
        return mt_rand(50, 95) / 100;
    }

    private function calculateThematicSimilarity(Dream $dream1, Dream $dream2): float
    {
        $themes1 = $dream1->analysis->themes ?? [];
        $themes2 = $dream2->analysis->themes ?? [];
        
        $symbols1 = collect($dream1->analysis->symbols ?? [])->pluck('symbol')->toArray();
        $symbols2 = collect($dream2->analysis->symbols ?? [])->pluck('symbol')->toArray();

        $sharedThemes = count(array_intersect($themes1, $themes2));
        $sharedSymbols = count(array_intersect($symbols1, $symbols2));
        $totalThemes = count(array_unique(array_merge($themes1, $themes2)));
        $totalSymbols = count(array_unique(array_merge($symbols1, $symbols2)));

        $themesSimilarity = $totalThemes > 0 ? $sharedThemes / $totalThemes : 0;
        $symbolsSimilarity = $totalSymbols > 0 ? $sharedSymbols / $totalSymbols : 0;

        return ($themesSimilarity + $symbolsSimilarity) / 2;
    }

    private function createDreamLink(
        Dream $dream,
        Dream $linkedDream,
        float $similarity,
        string $type,
        array $details
    ): void {
        DreamLink::updateOrCreate(
            [
                'dream_id' => $dream->id,
                'linked_dream_id' => $linkedDream->id,
                'user_id' => $this->userId,
            ],
            [
                'similarity_score' => $similarity,
                'similarity_type' => $type,
                'similarity_details' => $details,
                'link_reason' => $this->generateLinkReason($type, $similarity),
            ]
        );
    }

    private function generateLinkReason(string $type, float $similarity): string
    {
        $percentage = round($similarity * 100);
        
        return match($type) {
            'semantic' => "Bu rüyalar anlam olarak %{$percentage} benzerlik gösteriyor",
            'thematic' => "Bu rüyalar tema olarak %{$percentage} benzerlik gösteriyor",
            'symbolic' => "Bu rüyalar sembolik olarak %{$percentage} benzerlik gösteriyor",
            default => "Bu rüyalar %{$percentage} benzerlik gösteriyor"
        };
    }
}