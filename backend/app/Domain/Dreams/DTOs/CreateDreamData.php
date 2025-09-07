<?php

namespace App\Domain\Dreams\DTOs;

use Carbon\Carbon;

class CreateDreamData
{
    public function __construct(
        public string $content,
        public ?string $moodBefore = null,
        public ?string $moodAfter = null,
        public ?int $sleepQuality = null,
        public ?array $tags = null,
        public bool $isLucid = false,
        public bool $isNightmare = false,
        public bool $isRecurring = false,
        public ?Carbon $recordedAt = null,
        public ?Carbon $dreamDate = null,
        public string $privacyLevel = 'private',
        public bool $requestAnalysis = false
    ) {
        $this->dreamDate = $dreamDate ?? now()->toDateString();
    }

    public static function fromArray(array $data): self
    {
        return new self(
            content: $data['content'],
            moodBefore: $data['mood_before'] ?? null,
            moodAfter: $data['mood_after'] ?? null,
            sleepQuality: $data['sleep_quality'] ?? null,
            tags: $data['tags'] ?? null,
            isLucid: $data['is_lucid'] ?? false,
            isNightmare: $data['is_nightmare'] ?? false,
            isRecurring: $data['is_recurring'] ?? false,
            recordedAt: isset($data['recorded_at']) ? Carbon::parse($data['recorded_at']) : null,
            dreamDate: isset($data['dream_date']) ? Carbon::parse($data['dream_date']) : now(),
            privacyLevel: $data['privacy_level'] ?? 'private',
            requestAnalysis: $data['request_analysis'] ?? false
        );
    }

    public function toArray(): array
    {
        return [
            'content' => $this->content,
            'mood_before' => $this->moodBefore,
            'mood_after' => $this->moodAfter,
            'sleep_quality' => $this->sleepQuality,
            'tags' => $this->tags,
            'is_lucid' => $this->isLucid,
            'is_nightmare' => $this->isNightmare,
            'is_recurring' => $this->isRecurring,
            'recorded_at' => $this->recordedAt,
            'dream_date' => $this->dreamDate,
            'privacy_level' => $this->privacyLevel,
            'request_analysis' => $this->requestAnalysis,
        ];
    }
}