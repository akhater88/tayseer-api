<?php

namespace Tests\Unit\Models;

use App\Models\ChatRequest;
use App\Models\UserMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_for_users(): void
    {
        $user1 = User::factory()->male()->create();
        $user2 = User::factory()->female()->create();

        $match = UserMatch::createForUsers($user1, $user2);

        $this->assertEquals($user1->id, $match->user_1_id);
        $this->assertEquals($user2->id, $match->user_2_id);
        $this->assertEquals('active', $match->status);
        $this->assertNotNull($match->matched_at);
    }

    public function test_get_other_user(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $match = UserMatch::factory()->create([
            'user_1_id' => $user1->id,
            'user_2_id' => $user2->id,
        ]);

        $this->assertEquals($user2->id, $match->getOtherUser($user1)->id);
        $this->assertEquals($user1->id, $match->getOtherUser($user2)->id);
    }

    public function test_has_user(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();
        $match = UserMatch::factory()->create([
            'user_1_id' => $user1->id,
            'user_2_id' => $user2->id,
        ]);

        $this->assertTrue($match->hasUser($user1));
        $this->assertTrue($match->hasUser($user2));
        $this->assertFalse($match->hasUser($user3));
    }

    public function test_is_active(): void
    {
        $activeMatch = UserMatch::factory()->create();
        $endedMatch = UserMatch::factory()->ended()->create();

        $this->assertTrue($activeMatch->isActive());
        $this->assertFalse($endedMatch->isActive());
    }

    public function test_end(): void
    {
        $match = UserMatch::factory()->create();
        $match->end();

        $this->assertEquals('ended', $match->status);
    }

    public function test_find_between_users(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();

        $match = UserMatch::factory()->create([
            'user_1_id' => $user1->id,
            'user_2_id' => $user2->id,
        ]);

        $found = UserMatch::findBetweenUsers($user1, $user2);
        $this->assertNotNull($found);
        $this->assertEquals($match->id, $found->id);

        // Should also work in reverse
        $foundReverse = UserMatch::findBetweenUsers($user2, $user1);
        $this->assertNotNull($foundReverse);
        $this->assertEquals($match->id, $foundReverse->id);

        // Should return null for non-matched users
        $this->assertNull(UserMatch::findBetweenUsers($user1, $user3));
    }

    public function test_has_chat_request(): void
    {
        $match = UserMatch::factory()->create();
        $this->assertFalse($match->hasChatRequest());

        ChatRequest::factory()->create(['match_id' => $match->id]);
        $this->assertTrue($match->hasChatRequest());
    }

    public function test_has_approved_chat(): void
    {
        $match = UserMatch::factory()->create();
        $this->assertFalse($match->hasApprovedChat());

        ChatRequest::factory()->create(['match_id' => $match->id]);
        $this->assertFalse($match->hasApprovedChat());

        ChatRequest::query()->update(['status' => 'approved']);
        $this->assertTrue($match->hasApprovedChat());
    }

    public function test_scope_active(): void
    {
        UserMatch::factory()->create();
        UserMatch::factory()->ended()->create();

        $this->assertEquals(1, UserMatch::active()->count());
    }

    public function test_scope_for_user(): void
    {
        $user = User::factory()->create();
        $other1 = User::factory()->create();
        $other2 = User::factory()->create();
        $other3 = User::factory()->create();

        UserMatch::factory()->create(['user_1_id' => $user->id, 'user_2_id' => $other1->id]);
        UserMatch::factory()->create(['user_1_id' => $other2->id, 'user_2_id' => $user->id]);
        UserMatch::factory()->create(['user_1_id' => $other1->id, 'user_2_id' => $other3->id]);

        $this->assertEquals(2, UserMatch::forUser($user)->count());
    }
}
