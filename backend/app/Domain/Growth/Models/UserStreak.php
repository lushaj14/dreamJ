<?php

namespace App\Domain\Growth\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserStreak extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'streak_type',
        'current_streak',
        'longest_streak',
        'last_activity_date',
        'started_at',
        'broken_at',
        'is_active',
    ];

    protected $casts = [
        'current_streak' => 'integer',
        'longest_streak' => 'integer',
        'last_activity_date' => 'date',
        'started_at' => 'datetime',
        'broken_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    const TYPE_DREAM_RECORDING = 'dream_recording';
    const TYPE_AI_ANALYSIS = 'ai_analysis';
    const TYPE_COMMUNITY_ENGAGEMENT = 'community_engagement';

    /**
     * Get the user who owns this streak
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Update streak based on activity
     */
    public function updateStreak(\Carbon\Carbon $activityDate): array
    {
        $today = $activityDate->toDateString();
        $yesterday = $activityDate->subDay()->toDateString();
        $lastActivity = $this->last_activity_date?->toDateString();

        $result = [
            'streak_continued' => false,
            'streak_started' => false,
            'streak_broken' => false,
            'milestone_reached' => false,
            'previous_streak' => $this->current_streak,
            'current_streak' => $this->current_streak,
        ];

        // If activity is on the same day as last activity, no change
        if ($lastActivity === $today) {
            return $result;
        }

        // If activity is consecutive (yesterday was last activity)
        if ($lastActivity === $yesterday) {
            $this->current_streak += 1;
            $result['streak_continued'] = true;
        }
        // If this is the first activity or there was a gap
        else {
            if ($this->current_streak > 0) {
                $this->broken_at = now();
                $result['streak_broken'] = true;
                $result['previous_streak'] = $this->current_streak;
            }
            
            $this->current_streak = 1;
            $this->started_at = now();
            $this->is_active = true;
            $result['streak_started'] = true;
        }

        // Update longest streak if current exceeds it
        if ($this->current_streak > $this->longest_streak) {
            $this->longest_streak = $this->current_streak;
        }

        // Check if milestone reached
        $milestones = config('growth.gamification.badges.thresholds', []);
        $streakMilestones = [7, 14, 21, 30, 50, 100, 365];
        
        if (in_array($this->current_streak, $streakMilestones)) {
            $result['milestone_reached'] = true;
            $result['milestone_value'] = $this->current_streak;
        }

        $this->last_activity_date = $activityDate;
        $this->save();

        $result['current_streak'] = $this->current_streak;

        return $result;
    }

    /**
     * Check if streak is broken (no activity for more than 1 day)
     */
    public function checkIfBroken(): bool
    {
        if (!$this->is_active || !$this->last_activity_date) {
            return false;
        }

        $daysSinceLastActivity = now()->diffInDays($this->last_activity_date);
        
        if ($daysSinceLastActivity > 1) {
            $this->is_active = false;
            $this->broken_at = now();
            $this->save();
            
            return true;
        }

        return false;
    }

    /**
     * Get streak status for today
     */
    public function getTodayStatus(): array
    {
        $today = now()->toDateString();
        $lastActivity = $this->last_activity_date?->toDateString();
        
        if ($lastActivity === $today) {
            return [
                'status' => 'completed_today',
                'current_streak' => $this->current_streak,
                'can_extend' => false,
            ];
        }

        $yesterday = now()->subDay()->toDateString();
        if ($lastActivity === $yesterday) {
            return [
                'status' => 'can_extend',
                'current_streak' => $this->current_streak,
                'can_extend' => true,
            ];
        }

        return [
            'status' => 'broken',
            'current_streak' => 0,
            'can_extend' => false,
            'days_broken' => $this->last_activity_date ? now()->diffInDays($this->last_activity_date) - 1 : 0,
        ];
    }

    /**
     * Scope to get active streaks only
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get streaks by type
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('streak_type', $type);
    }

    /**
     * Scope to get streaks at risk of breaking (no activity today)
     */
    public function scopeAtRisk($query)
    {
        return $query->active()
                    ->where('last_activity_date', '<', now()->toDateString());
    }
}