<?php

namespace Tests\Feature;

use App\Domain\Auth\Models\User;
use App\Domain\Dreams\Models\Dream;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DreamManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_authenticated_user_can_create_dream(): void
    {
        Sanctum::actingAs($this->user);

        $dreamData = [
            'content' => 'I had a dream about flying over mountains with golden wings.',
            'mood_before' => 'calm',
            'mood_after' => 'happy',
            'sleep_quality' => 8,
            'tags' => ['flying', 'mountains', 'wings'],
            'is_lucid' => true,
            'is_nightmare' => false,
            'is_recurring' => false,
            'dream_date' => '2024-01-15',
            'privacy_level' => 'private',
            'request_analysis' => false,
        ];

        $response = $this->postJson('/api/v1/dreams', $dreamData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'content',
                    'mood_before',
                    'mood_after',
                    'sleep_quality',
                    'tags',
                    'is_lucid',
                    'is_nightmare',
                    'is_recurring',
                    'dream_date',
                    'privacy_level',
                ]
            ]);

        $this->assertDatabaseHas('dreams', [
            'user_id' => $this->user->id,
            'content' => $dreamData['content'],
            'is_lucid' => true,
            'sleep_quality' => 8,
        ]);
    }

    public function test_dream_creation_requires_minimum_content_length(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/v1/dreams', [
            'content' => 'Short', // Too short
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['content']);
    }

    public function test_user_can_view_their_own_dreams(): void
    {
        Sanctum::actingAs($this->user);

        Dream::factory()->count(3)->create(['user_id' => $this->user->id]);
        Dream::factory()->count(2)->create(); // Other user's dreams

        $response = $this->getJson('/api/v1/dreams');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'content',
                        'dream_date',
                        'privacy_level',
                    ]
                ],
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total'
                ]
            ]);

        $responseData = $response->json();
        $this->assertCount(3, $responseData['data']);
    }

    public function test_user_can_view_specific_dream(): void
    {
        Sanctum::actingAs($this->user);

        $dream = Dream::factory()->create(['user_id' => $this->user->id]);

        $response = $this->getJson("/api/v1/dreams/{$dream->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'content',
                    'mood_before',
                    'mood_after',
                    'sleep_quality',
                    'tags',
                    'dream_date',
                ]
            ]);
    }

    public function test_user_cannot_view_other_users_private_dreams(): void
    {
        Sanctum::actingAs($this->user);

        $otherUser = User::factory()->create();
        $privateDream = Dream::factory()->create([
            'user_id' => $otherUser->id,
            'privacy_level' => 'private'
        ]);

        $response = $this->getJson("/api/v1/dreams/{$privateDream->id}");

        $response->assertStatus(404);
    }

    public function test_user_can_update_their_own_dream(): void
    {
        Sanctum::actingAs($this->user);

        $dream = Dream::factory()->create(['user_id' => $this->user->id]);

        $updateData = [
            'content' => 'Updated dream content about a mystical forest journey.',
            'mood_after' => 'excited',
            'tags' => ['forest', 'mystical', 'journey'],
        ];

        $response = $this->putJson("/api/v1/dreams/{$dream->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Dream updated successfully'
            ]);

        $this->assertDatabaseHas('dreams', [
            'id' => $dream->id,
            'content' => $updateData['content'],
            'mood_after' => 'excited',
        ]);
    }

    public function test_user_can_delete_their_own_dream(): void
    {
        Sanctum::actingAs($this->user);

        $dream = Dream::factory()->create(['user_id' => $this->user->id]);

        $response = $this->deleteJson("/api/v1/dreams/{$dream->id}");

        $response->assertStatus(200)
            ->assertJson(['message' => 'Dream deleted successfully']);

        $this->assertSoftDeleted('dreams', ['id' => $dream->id]);
    }

    public function test_user_can_search_their_dreams(): void
    {
        Sanctum::actingAs($this->user);

        Dream::factory()->create([
            'user_id' => $this->user->id,
            'content' => 'Flying with eagles over mountains',
            'tags' => ['flying', 'eagles']
        ]);

        Dream::factory()->create([
            'user_id' => $this->user->id,
            'content' => 'Swimming in deep ocean',
            'tags' => ['swimming', 'ocean']
        ]);

        $response = $this->getJson('/api/v1/dreams/search?query=flying&tags[]=eagles');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'content', 'tags']
                ],
                'meta' => [
                    'total',
                    'query',
                    'filters'
                ]
            ]);

        $responseData = $response->json();
        $this->assertCount(1, $responseData['data']);
        $this->assertStringContainsString('flying', $responseData['data'][0]['content']);
    }

    public function test_user_can_get_dream_statistics(): void
    {
        Sanctum::actingAs($this->user);

        Dream::factory()->count(5)->create([
            'user_id' => $this->user->id,
            'is_lucid' => true,
            'sleep_quality' => 8
        ]);

        Dream::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'is_nightmare' => true,
            'sleep_quality' => 4
        ]);

        $response = $this->getJson('/api/v1/dreams/stats');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'total_dreams',
                    'analyzed_dreams',
                    'lucid_dreams',
                    'nightmares',
                    'dreams_this_month',
                    'average_sleep_quality',
                    'most_common_tags',
                    'analysis_completion_rate',
                    'lucid_dream_percentage',
                    'nightmare_percentage',
                ]
            ]);

        $stats = $response->json('data');
        $this->assertEquals(8, $stats['total_dreams']);
        $this->assertEquals(5, $stats['lucid_dreams']);
        $this->assertEquals(3, $stats['nightmares']);
    }

    public function test_premium_user_can_request_analysis(): void
    {
        $premiumUser = User::factory()->create(['subscription_status' => 'premium']);
        Sanctum::actingAs($premiumUser);

        $dream = Dream::factory()->create(['user_id' => $premiumUser->id]);

        $response = $this->postJson("/api/v1/dreams/{$dream->id}/analyze");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Dream analysis requested successfully. You will be notified when analysis is complete.'
            ]);

        $this->assertDatabaseHas('dreams', [
            'id' => $dream->id,
            'analysis_requested' => true,
        ]);
    }

    public function test_unauthenticated_user_cannot_access_dreams(): void
    {
        $response = $this->getJson('/api/v1/dreams');

        $response->assertStatus(401);
    }
}