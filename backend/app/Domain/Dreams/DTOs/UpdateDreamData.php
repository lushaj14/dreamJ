<?php

namespace App\Domain\Dreams\DTOs;

use Carbon\Carbon;

class UpdateDreamData
{
    public function __construct(
        public ?string $content = null,
        public ?string $moodBefore = null,
        public ?string $moodAfter = null,
        public ?int $sleepQuality = null,
        public ?array $tags = null,
        public ?bool $isLucid = null,
        public ?bool $isNightmare = null,
        public ?bool $isRecurring = null,
        public ?Carbon $dreamDate = null,
        public ?string $privacyLevel = null
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            content: $data['content'] ?? null,
            moodBefore: $data['mood_before'] ?? null,
            moodAfter: $data['mood_after'] ?? null,
            sleepQuality: $data['sleep_quality'] ?? null,
            tags: $data['tags'] ?? null,
            isLucid: $data['is_lucid'] ?? null,
            isNightmare: $data['is_nightmare'] ?? null,
            isRecurring: $data['is_recurring'] ?? null,
            dreamDate: isset($data['dream_date']) ? Carbon::parse($data['dream_date']) : null,
            privacyLevel: $data['privacy_level'] ?? null
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'content' => $this->content,
            'mood_before' => $this->moodBefore,
            'mood_after' => $this->moodAfter,
            'sleep_quality' => $this->sleepQuality,
            'tags' => $this->tags,
            'is_lucid' => $this->isLucid,
            'is_nightmare' => $this->isNightmare,
            'is_recurring' => $this->isRecurring,
            'dream_date' => $this->dreamDate,
            'privacy_level' => $this->privacyLevel,
        ], function ($value) {
            return $value !== null;
        });
    }
}