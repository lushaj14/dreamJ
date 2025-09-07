<?php

namespace App\Domain\Analysis\Models;

use App\Domain\Auth\Models\User;
use App\Domain\Dreams\Models\Dream;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DreamAnalysis extends Model
{
    use HasFactory;

    protected $fillable = [
        'dream_id',
        'user_id',
        'ai_provider',
        'ai_model',
        'summary',
        'emotions',
        'symbols',
        'themes',
        'probability_map',
        'cautions',
        'suggestions',
        'embedding',
        'confidence_score',
        'processing_time_ms',
        'raw_response',
    ];

    protected $casts = [
        'emotions' => 'array',
        'symbols' => 'array',
        'themes' => 'array',
        'probability_map' => 'array',
        'cautions' => 'array',
        'suggestions' => 'array',
        'raw_response' => 'array',
        'confidence_score' => 'decimal:2',
    ];

    // Relationships
    public function dream(): BelongsTo
    {
        return $this->belongsTo(Dream::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByProvider($query, string $provider)
    {
        return $query->where('ai_provider', $provider);
    }

    public function scopeHighConfidence($query, float $threshold = 0.7)
    {
        return $query->where('confidence_score', '>=', $threshold);
    }

    public function scopeWithCautions($query)
    {
        return $query->whereNotNull('cautions')
                    ->where('cautions', '!=', '[]');
    }

    // Methods
    public function isHighConfidence(): bool
    {
        return $this->confidence_score >= 0.7;
    }

    public function hasCautions(): bool
    {
        return !empty($this->cautions);
    }

    public function hasSymbol(string $symbol): bool
    {
        return collect($this->symbols)->contains('symbol', $symbol);
    }

    public function hasEmotion(string $emotion): bool
    {
        return collect($this->emotions)->contains('emotion', $emotion);
    }

    public function hasTheme(string $theme): bool
    {
        return collect($this->themes)->contains('theme', $theme);
    }

    public function getMainEmotions(int $limit = 3): array
    {
        return collect($this->emotions)
            ->sortByDesc('score')
            ->take($limit)
            ->values()
            ->toArray();
    }

    public function getMainSymbols(int $limit = 5): array
    {
        return collect($this->symbols)
            ->sortByDesc('confidence')
            ->take($limit)
            ->values()
            ->toArray();
    }

    public function getProcessingTimeInSeconds(): float
    {
        return $this->processing_time_ms ? $this->processing_time_ms / 1000 : 0;
    }
}