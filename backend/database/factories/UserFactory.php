<?php

namespace Database\Factories;

use App\Domain\Auth\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => Hash::make('password'), // password
            'remember_token' => Str::random(10),
            'timezone' => fake()->randomElement(['Europe/Istanbul', 'America/New_York', 'Europe/London']),
            'locale' => fake()->randomElement(['tr', 'en']),
            'preferences' => [
                'notifications' => [
                    'analysis_complete' => true,
                    'weekly_insights' => true,
                    'community_updates' => false,
                ],
                'analysis_language' => 'tr',
                'theme' => 'light',
            ],
            'profile' => [
                'age_range' => fake()->randomElement(['18-25', '26-35', '36-45', '46-55', '55+']),
                'interests' => fake()->randomElements(
                    ['psychology', 'spirituality', 'self-improvement', 'creativity', 'meditation', 'dream-work'],
                    fake()->numberBetween(1, 3)
                ),
            ],
            'privacy_consents_given' => true,
            'privacy_consents_at' => now(),
            'marketing_consents_given' => fake()->boolean(30),
            'marketing_consents_at' => fake()->boolean(30) ? now() : null,
            'last_active_at' => fake()->dateTimeBetween('-30 days', 'now'),
            'subscription_status' => 'free',
            'subscription_ends_at' => null,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function premium(): static
    {
        return $this->state(fn (array $attributes) => [
            'subscription_status' => 'premium',
            'subscription_ends_at' => fake()->dateTimeBetween('now', '+1 year'),
        ]);
    }

    public function withoutConsents(): static
    {
        return $this->state(fn (array $attributes) => [
            'privacy_consents_given' => false,
            'privacy_consents_at' => null,
            'marketing_consents_given' => false,
            'marketing_consents_at' => null,
        ]);
    }

    public function turkish(): static
    {
        return $this->state(fn (array $attributes) => [
            'timezone' => 'Europe/Istanbul',
            'locale' => 'tr',
            'preferences' => array_merge($attributes['preferences'] ?? [], [
                'analysis_language' => 'tr'
            ]),
        ]);
    }

    public function english(): static
    {
        return $this->state(fn (array $attributes) => [
            'timezone' => 'America/New_York',
            'locale' => 'en',
            'preferences' => array_merge($attributes['preferences'] ?? [], [
                'analysis_language' => 'en'
            ]),
        ]);
    }
}