<?php

namespace Tests\Unit\Models;

use App\Enums\Gender;
use App\Enums\InterestStatus;
use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\Block;
use App\Models\Favorite;
use App\Models\Interest;
use App\Models\UserMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_slug_is_generated_on_create(): void
    {
        $user = User::factory()->create(['username' => 'testuser']);
        $this->assertNotNull($user->slug);
        $this->assertStringStartsWith('testuser-', $user->slug);
    }

    public function test_slug_is_unique(): void
    {
        $user1 = User::factory()->create(['username' => 'ahmed1']);
        $user2 = User::factory()->create(['username' => 'ahmed2']);

        // Slugs should be different since usernames are different
        $this->assertNotEquals($user1->slug, $user2->slug);
        $this->assertStringStartsWith('ahmed1-', $user1->slug);
        $this->assertStringStartsWith('ahmed2-', $user2->slug);
    }

    public function test_is_male(): void
    {
        $user = User::factory()->male()->create();
        $this->assertTrue($user->isMale());
        $this->assertFalse($user->isFemale());
    }

    public function test_is_female(): void
    {
        $user = User::factory()->female()->create();
        $this->assertTrue($user->isFemale());
        $this->assertFalse($user->isMale());
    }

    public function test_is_active(): void
    {
        $activeUser = User::factory()->create();
        $pendingUser = User::factory()->pending()->create();

        $this->assertTrue($activeUser->isActive());
        $this->assertFalse($pendingUser->isActive());
    }

    public function test_is_convert(): void
    {
        $convertUser = User::factory()->convert()->create();
        $normalUser = User::factory()->create();

        $this->assertTrue($convertUser->isConvert());
        $this->assertFalse($normalUser->isConvert());
    }

    public function test_needs_guardian_approval(): void
    {
        $female = User::factory()->female()->create();
        $male = User::factory()->male()->create();
        $convertFemale = User::factory()->female()->convert()->create();

        $this->assertTrue($female->needsGuardianApproval());
        $this->assertFalse($male->needsGuardianApproval());
        $this->assertFalse($convertFemale->needsGuardianApproval());
    }

    public function test_is_online(): void
    {
        $onlineUser = User::factory()->create(['last_online_at' => now()]);
        $offlineUser = User::factory()->offline()->create();

        $this->assertTrue($onlineUser->isOnline());
        $this->assertFalse($offlineUser->isOnline());
    }

    public function test_update_last_online(): void
    {
        $user = User::factory()->offline()->create();
        $this->assertFalse($user->isOnline());

        $user->updateLastOnline();
        $user->refresh();

        $this->assertTrue($user->isOnline());
    }

    public function test_has_blocked(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $this->assertFalse($user1->hasBlocked($user2));

        Block::factory()->create([
            'blocker_id' => $user1->id,
            'blocked_id' => $user2->id,
        ]);

        $this->assertTrue($user1->hasBlocked($user2));
    }

    public function test_is_blocked_by(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        Block::factory()->create([
            'blocker_id' => $user2->id,
            'blocked_id' => $user1->id,
        ]);

        $this->assertTrue($user1->isBlockedBy($user2));
    }

    public function test_has_sent_interest_to(): void
    {
        $sender = User::factory()->male()->create();
        $receiver = User::factory()->female()->create();

        $this->assertFalse($sender->hasSentInterestTo($receiver));

        Interest::factory()->create([
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
        ]);

        $this->assertTrue($sender->hasSentInterestTo($receiver));
    }

    public function test_has_mutual_interest_with(): void
    {
        $user1 = User::factory()->male()->create();
        $user2 = User::factory()->female()->create();

        $this->assertFalse($user1->hasMutualInterestWith($user2));

        UserMatch::factory()->create([
            'user_1_id' => $user1->id,
            'user_2_id' => $user2->id,
        ]);

        $this->assertTrue($user1->hasMutualInterestWith($user2));
    }

    public function test_scope_active(): void
    {
        User::factory()->create();
        User::factory()->pending()->create();
        User::factory()->banned()->create();

        $this->assertEquals(1, User::active()->count());
    }

    public function test_scope_male(): void
    {
        User::factory()->male()->create();
        User::factory()->female()->create();

        $this->assertEquals(1, User::male()->count());
    }

    public function test_scope_female(): void
    {
        User::factory()->male()->create();
        User::factory()->female()->create();

        $this->assertEquals(1, User::female()->count());
    }

    public function test_scope_members(): void
    {
        User::factory()->create();
        User::factory()->guardian()->create();

        $this->assertEquals(1, User::members()->count());
    }

    public function test_scope_not_blocked(): void
    {
        $user = User::factory()->create();
        $other1 = User::factory()->create();
        $other2 = User::factory()->create();

        Block::factory()->create([
            'blocker_id' => $user->id,
            'blocked_id' => $other1->id,
        ]);

        $notBlocked = User::notBlocked($user)
            ->where('id', '!=', $user->id)
            ->get();

        $this->assertEquals(1, $notBlocked->count());
        $this->assertEquals($other2->id, $notBlocked->first()->id);
    }

    public function test_route_key_name(): void
    {
        $user = User::factory()->create();
        $this->assertEquals('slug', $user->getRouteKeyName());
    }

    public function test_password_is_hidden(): void
    {
        $user = User::factory()->create();
        $array = $user->toArray();

        $this->assertArrayNotHasKey('password', $array);
        $this->assertArrayNotHasKey('remember_token', $array);
    }

    public function test_gender_is_cast_to_enum(): void
    {
        $user = User::factory()->male()->create();
        $this->assertInstanceOf(Gender::class, $user->gender);
        $this->assertEquals(Gender::Male, $user->gender);
    }

    public function test_status_is_cast_to_enum(): void
    {
        $user = User::factory()->create();
        $this->assertInstanceOf(UserStatus::class, $user->status);
    }

    public function test_user_type_is_cast_to_enum(): void
    {
        $user = User::factory()->guardian()->create();
        $this->assertInstanceOf(UserType::class, $user->user_type);
        $this->assertEquals(UserType::Guardian, $user->user_type);
    }

    public function test_get_all_matches(): void
    {
        $user = User::factory()->create();
        $other1 = User::factory()->create();
        $other2 = User::factory()->create();

        UserMatch::factory()->create(['user_1_id' => $user->id, 'user_2_id' => $other1->id]);
        UserMatch::factory()->create(['user_1_id' => $other2->id, 'user_2_id' => $user->id]);

        $this->assertEquals(2, $user->getAllMatches()->count());
    }
}
