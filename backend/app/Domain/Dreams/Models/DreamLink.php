<?php

namespace App\Domain\Dreams\Models;

use App\Domain\Auth\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DreamLink extends Model
{
    use HasFactory;

    protected $fillable = [
        'dream_id',
        'linked_dream_id',
        'user_id',
        'similarity_score',
        'similarity_type',
        'similarity_details',
        'link_reason',
        'is_verified',
    ];

    protected $casts = [
        'similarity_score' => 'decimal:4',
        'similarity_details' => 'array',
        'is_verified' => 'boolean',
    ];

    // Relationships
    public function dream(): BelongsTo
    {
        return $this->belongsTo(Dream::class);
    }

    public function linkedDream(): BelongsTo
    {
        return $this->belongsTo(Dream::class, 'linked_dream_id');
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

    public function scopeByType($query, string $type)
    {
        return $query->where('similarity_type', $type);
    }

    public function scopeHighSimilarity($query, float $threshold = 0.7)
    {
        return $query->where('similarity_score', '>=', $threshold);
    }

    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }
}