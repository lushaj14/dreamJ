<?php

namespace Tests\Feature\Growth;

use Tests\TestCase;
use App\Models\User;
use App\Domain\Growth\Models\ReferralLink;
use App\Domain\Growth\Models\Referral;
use App\Domain\Growth\Actions\CreateReferralLinkAction;
use App\Domain\Growth\Actions\ProcessReferralAction;
use App\Domain\Growth\DTOs\ReferralLinkDTO;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;

class ReferralSystemTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private CreateReferralLinkAction $createAction;
    private ProcessReferralAction $processAction;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->createAction = new CreateReferralLinkAction();
        $this->processAction = new ProcessReferralAction();
        
        // Clear rate limits
        RateLimiter::clear("referral_creation:{$this->user->id}");
    }

    /** @test */
    public function it_creates_referral_link_successfully()
    {
        $dto = ReferralLinkDTO::from([
            'user_id' => $this->user->id,
            'campaign' => 'test_campaign',
            'source' => 'mobile_app',
            'metadata' => ['test' => 'data'],
        ]);

        $referralLink = $this->createAction->execute($dto);

        $this->assertInstanceOf(ReferralLink::class, $referralLink);
        $this->assertEquals($this->user->id, $referralLink->user_id);
        $this->assertEquals('test_campaign', $referralLink->campaign);
        $this->assertEquals('mobile_app', $referralLink->source);
        $this->assertTrue($referralLink->is_active);
        $this->assertNotEmpty($referralLink->code);
        $this->assertEquals(8, strlen($referralLink->code));
    }

    /** @test */
    public function it_generates_unique_referral_codes()
    {
        $dto1 = ReferralLinkDTO::from(['user_id' => $this->user->id]);
        $dto2 = ReferralLinkDTO::from(['user_id' => $this->user->id]);

        $link1 = $this->createAction->execute($dto1);
        $link2 = $this->createAction->execute($dto2);

        $this->assertNotEquals($link1->code, $link2->code);
    }

    /** @test */
    public function it_enforces_rate_limits()
    {
        $dto = ReferralLinkDTO::from(['user_id' => $this->user->id]);

        // Create multiple links quickly
        for ($i = 0; $i < 5; $i++) {
            $this->createAction->execute($dto);
        }

        // Should hit rate limit on 6th attempt
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->createAction->execute($dto);
    }

    /** @test */
    public function it_processes_valid_referral_successfully()
    {
        Queue::fake();

        // Create referral link
        $referralLink = ReferralLink::factory()->create([
            'user_id' => User::factory()->create()->id,
            'is_active' => true,
            'expires_at' => now()->addDays(30),
        ]);

        // Create new user to be referred
        $newUser = User::factory()->create();

        $result = $this->processAction->execute([
            'referral_code' => $referralLink->code,
            'new_user_id' => $newUser->id,
            'device_info' => ['platform' => 'ios'],
        ]);

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('referral_id', $result);

        // Check referral was created
        $referral = Referral::find($result['referral_id']);
        $this->assertNotNull($referral);
        $this->assertEquals($referralLink->id, $referral->referral_link_id);
        $this->assertEquals($newUser->id, $referral->referred_user_id);
        $this->assertEquals(Referral::STATUS_COMPLETED, $referral->status);

        // Check link usage was incremented
        $referralLink->refresh();
        $this->assertEquals(1, $referralLink->used_count);
    }

    /** @test */
    public function it_rejects_invalid_referral_code()
    {
        $newUser = User::factory()->create();

        $result = $this->processAction->execute([
            'referral_code' => 'INVALID123',
            'new_user_id' => $newUser->id,
        ]);

        $this->assertFalse($result['success']);
        $this->assertEquals('Invalid or expired referral code', $result['message']);
    }

    /** @test */
    public function it_rejects_expired_referral_link()
    {
        $referralLink = ReferralLink::factory()->create([
            'is_active' => true,
            'expires_at' => now()->subDay(),
        ]);

        $newUser = User::factory()->create();

        $result = $this->processAction->execute([
            'referral_code' => $referralLink->code,
            'new_user_id' => $newUser->id,
        ]);

        $this->assertFalse($result['success']);
        $this->assertEquals('Invalid or expired referral code', $result['message']);
    }

    /** @test */
    public function it_prevents_self_referral()
    {
        $referralLink = ReferralLink::factory()->create([
            'user_id' => $this->user->id,
            'is_active' => true,
        ]);

        $result = $this->processAction->execute([
            'referral_code' => $referralLink->code,
            'new_user_id' => $this->user->id,
        ]);

        $this->assertFalse($result['success']);
        $this->assertEquals('Cannot use your own referral code', $result['message']);
    }

    /** @test */
    public function it_prevents_double_referral()
    {
        $referralLink = ReferralLink::factory()->create([
            'is_active' => true,
        ]);

        $newUser = User::factory()->create();

        // Create existing referral
        Referral::factory()->create([
            'referred_user_id' => $newUser->id,
        ]);

        $result = $this->processAction->execute([
            'referral_code' => $referralLink->code,
            'new_user_id' => $newUser->id,
        ]);

        $this->assertFalse($result['success']);
        $this->assertEquals('User has already been referred', $result['message']);
    }

    /** @test */
    public function it_respects_max_uses_limit()
    {
        $referralLink = ReferralLink::factory()->create([
            'is_active' => true,
            'max_uses' => 1,
            'used_count' => 1,
        ]);

        $newUser = User::factory()->create();

        $result = $this->processAction->execute([
            'referral_code' => $referralLink->code,
            'new_user_id' => $newUser->id,
        ]);

        $this->assertFalse($result['success']);
        $this->assertEquals('Invalid or expired referral code', $result['message']);
    }

    /** @test */
    public function it_awards_premium_days_correctly()
    {
        config(['growth.referrals.reward_days' => 7]);
        config(['growth.referrals.referrer_reward_days' => 3]);

        $referrer = User::factory()->create();
        $referralLink = ReferralLink::factory()->create([
            'user_id' => $referrer->id,
            'is_active' => true,
        ]);

        $newUser = User::factory()->create();

        $result = $this->processAction->execute([
            'referral_code' => $referralLink->code,
            'new_user_id' => $newUser->id,
        ]);

        $this->assertTrue($result['success']);
        $this->assertEquals(7, $result['reward_days']);
        $this->assertEquals(3, $result['referrer_reward_days']);

        // Check premium days were awarded
        $newUser->refresh();
        $referrer->refresh();

        $this->assertNotNull($newUser->premium_until);
        $this->assertNotNull($referrer->premium_until);
        $this->assertEquals(7, now()->diffInDays($newUser->premium_until, false));
        $this->assertEquals(3, now()->diffInDays($referrer->premium_until, false));
    }

    /** @test */
    public function referral_link_scope_active_works_correctly()
    {
        $activeLink = ReferralLink::factory()->create([
            'is_active' => true,
            'expires_at' => now()->addDays(30),
        ]);

        $inactiveLink = ReferralLink::factory()->create([
            'is_active' => false,
        ]);

        $expiredLink = ReferralLink::factory()->create([
            'is_active' => true,
            'expires_at' => now()->subDay(),
        ]);

        $maxUsesLink = ReferralLink::factory()->create([
            'is_active' => true,
            'max_uses' => 1,
            'used_count' => 1,
        ]);

        $activeLinks = ReferralLink::active()->get();

        $this->assertCount(1, $activeLinks);
        $this->assertEquals($activeLink->id, $activeLinks->first()->id);
    }

    /** @test */
    public function it_handles_referral_stats_correctly()
    {
        $referrer = User::factory()->create();
        
        // Create multiple referral links and referrals
        $link1 = ReferralLink::factory()->create(['user_id' => $referrer->id]);
        $link2 = ReferralLink::factory()->create(['user_id' => $referrer->id]);

        Referral::factory()->create([
            'referral_link_id' => $link1->id,
            'referrer_user_id' => $referrer->id,
            'status' => Referral::STATUS_COMPLETED,
            'reward_days_given' => 7,
            'referrer_reward_days' => 3,
        ]);

        Referral::factory()->create([
            'referral_link_id' => $link2->id,
            'referrer_user_id' => $referrer->id,
            'status' => Referral::STATUS_PENDING,
        ]);

        // Test relationship methods
        $this->assertCount(2, $referrer->referralLinks);
        $this->assertCount(1, $link1->successfulReferrals);
        $this->assertCount(0, $link2->successfulReferrals);
    }
}