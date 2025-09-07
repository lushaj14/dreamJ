<?php

namespace Database\Factories;

use App\Domain\Auth\Models\User;
use App\Domain\Dreams\Models\Dream;
use Illuminate\Database\Eloquent\Factories\Factory;

class DreamFactory extends Factory
{
    protected $model = Dream::class;

    public function definition(): array
    {
        $dreamContents = [
            'I was flying over a vast ocean with crystal clear water. The feeling of freedom was incredible as I soared between clouds.',
            'I found myself in an ancient library with books that glowed when touched. Each book contained memories of strangers.',
            'I was running through a forest of giant mushrooms while being chased by a friendly dragon who just wanted to play.',
            'I stood on top of a mountain made of glass, looking down at a city of lights floating in the sky.',
            'I was swimming underwater and could breathe normally. Schools of colorful fish swam around me in perfect harmony.',
            'I was in my childhood home, but all the rooms were rearranged and filled with doors that led to different seasons.',
            'I was talking to animals in a magical garden where the flowers sang lullabies and the trees danced.',
            'I was on a train that traveled through space, visiting different planets and meeting alien civilizations.',
            'I was painting with colors that don\'t exist in real life, creating landscapes that changed as I watched them.',
            'I was in a maze made of mirrors, each reflection showing a different version of myself from parallel universes.',
        ];

        $moods = ['happy', 'sad', 'anxious', 'calm', 'excited', 'angry', 'neutral', 'confused'];
        $tagOptions = [
            'flying', 'water', 'animals', 'family', 'childhood', 'adventure', 'fear', 'love',
            'school', 'work', 'home', 'travel', 'magic', 'colors', 'music', 'friends',
            'nature', 'city', 'space', 'transformation', 'chase', 'falling', 'climbing'
        ];

        $isLucid = fake()->boolean(15); // 15% chance of lucid dream
        $isNightmare = fake()->boolean(10); // 10% chance of nightmare
        $isRecurring = fake()->boolean(8); // 8% chance of recurring dream

        return [
            'user_id' => User::factory(),
            'content' => fake()->randomElement($dreamContents),
            'mood_before' => fake()->randomElement($moods),
            'mood_after' => fake()->randomElement($moods),
            'sleep_quality' => fake()->numberBetween(1, 10),
            'tags' => fake()->randomElements($tagOptions, fake()->numberBetween(1, 5)),
            'is_lucid' => $isLucid,
            'is_nightmare' => $isNightmare,
            'is_recurring' => $isRecurring,
            'recorded_at' => fake()->dateTimeBetween('-6 months', 'now'),
            'dream_date' => fake()->dateTimeBetween('-6 months', 'now'),
            'privacy_level' => fake()->randomElement(['private', 'shared', 'public']),
            'analysis_requested' => fake()->boolean(30),
            'analysis_completed' => function (array $attributes) {
                return $attributes['analysis_requested'] ? fake()->boolean(80) : false;
            },
            'analysis_requested_at' => function (array $attributes) {
                return $attributes['analysis_requested'] ? fake()->dateTimeBetween($attributes['dream_date'], 'now') : null;
            },
            'analysis_completed_at' => function (array $attributes) {
                return $attributes['analysis_completed'] ? fake()->dateTimeBetween($attributes['analysis_requested_at'], 'now') : null;
            },
        ];
    }

    public function lucid(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_lucid' => true,
            'content' => 'I realized I was dreaming and took control of the dream. I decided to fly and explore a magical landscape that I created with my mind.',
        ]);
    }

    public function nightmare(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_nightmare' => true,
            'mood_before' => fake()->randomElement(['anxious', 'neutral']),
            'mood_after' => fake()->randomElement(['anxious', 'sad', 'confused']),
            'sleep_quality' => fake()->numberBetween(1, 5),
            'content' => 'I was being chased through dark corridors by an unseen presence. No matter how fast I ran, I could hear footsteps getting closer.',
        ]);
    }

    public function recurring(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_recurring' => true,
            'content' => 'I found myself in the same house I\'ve dreamed about many times before. The layout is familiar but the rooms keep changing their purpose.',
        ]);
    }

    public function analyzed(): static
    {
        return $this->state(fn (array $attributes) => [
            'analysis_requested' => true,
            'analysis_completed' => true,
            'analysis_requested_at' => fake()->dateTimeBetween('-30 days', '-1 day'),
            'analysis_completed_at' => fake()->dateTimeBetween($attributes['analysis_requested_at'] ?? '-29 days', 'now'),
        ]);
    }

    public function pendingAnalysis(): static
    {
        return $this->state(fn (array $attributes) => [
            'analysis_requested' => true,
            'analysis_completed' => false,
            'analysis_requested_at' => fake()->dateTimeBetween('-7 days', 'now'),
            'analysis_completed_at' => null,
        ]);
    }

    public function public(): static
    {
        return $this->state(fn (array $attributes) => [
            'privacy_level' => 'public',
        ]);
    }

    public function private(): static
    {
        return $this->state(fn (array $attributes) => [
            'privacy_level' => 'private',
        ]);
    }

    public function recent(): static
    {
        return $this->state(fn (array $attributes) => [
            'recorded_at' => fake()->dateTimeBetween('-7 days', 'now'),
            'dream_date' => fake()->dateTimeBetween('-7 days', 'now'),
        ]);
    }

    public function highQualitySleep(): static
    {
        return $this->state(fn (array $attributes) => [
            'sleep_quality' => fake()->numberBetween(7, 10),
            'mood_before' => 'calm',
            'mood_after' => fake()->randomElement(['happy', 'calm', 'excited']),
        ]);
    }
}