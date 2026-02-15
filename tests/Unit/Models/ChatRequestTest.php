<?php

namespace Tests\Unit\Models;

use App\Enums\ChatRequestStatus;
use App\Models\ChatRequest;
use App\Models\Guardian;
use App\Models\UserMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_helpers(): void
    {
        $pendingFemale = ChatRequest::factory()->create([
            'status' => ChatRequestStatus::PendingFemale,
        ]);
        $this->assertTrue($pendingFemale->isPendingFemale());
        $this->assertFalse($pendingFemale->isPendingGuardian());
        $this->assertFalse($pendingFemale->isApproved());
        $this->assertFalse($pendingFemale->isRejected());
    }

    public function test_approve_by_female_for_convert(): void
    {
        $male = User::factory()->male()->create();
        $female = User::factory()->female()->convert()->create();
        $match = UserMatch::factory()->create([
            'user_1_id' => $male->id,
            'user_2_id' => $female->id,
        ]);

        $chatRequest = ChatRequest::factory()->create([
            'match_id' => $match->id,
            'requester_id' => $male->id,
            'receiver_id' => $female->id,
            'status' => ChatRequestStatus::PendingFemale,
        ]);

        $chatRequest->approveByFemale();

        $this->assertEquals(ChatRequestStatus::Approved, $chatRequest->status);
    }

    public function test_approve_by_female_with_guardian(): void
    {
        $male = User::factory()->male()->create();
        $female = User::factory()->female()->create();
        $guardianUser = User::factory()->guardian()->create();

        Guardian::factory()->create([
            'guardian_user_id' => $guardianUser->id,
            'female_user_id' => $female->id,
            'status' => 'active',
        ]);

        $match = UserMatch::factory()->create([
            'user_1_id' => $male->id,
            'user_2_id' => $female->id,
        ]);

        $chatRequest = ChatRequest::factory()->create([
            'match_id' => $match->id,
            'requester_id' => $male->id,
            'receiver_id' => $female->id,
            'status' => ChatRequestStatus::PendingFemale,
        ]);

        $chatRequest->approveByFemale();

        $this->assertEquals(ChatRequestStatus::PendingGuardian, $chatRequest->status);
        $this->assertEquals($guardianUser->id, $chatRequest->guardian_id);
    }

    public function test_reject_by_female(): void
    {
        $chatRequest = ChatRequest::factory()->create([
            'status' => ChatRequestStatus::PendingFemale,
        ]);

        $chatRequest->rejectByFemale();
        $this->assertEquals(ChatRequestStatus::Rejected, $chatRequest->status);
    }

    public function test_approve_by_guardian(): void
    {
        $chatRequest = ChatRequest::factory()->pendingGuardian()->create();

        $chatRequest->approveByGuardian();

        $this->assertEquals(ChatRequestStatus::Approved, $chatRequest->status);
        $this->assertNotNull($chatRequest->guardian_reviewed_at);
        $this->assertEquals('approved', $chatRequest->guardian_decision);
    }

    public function test_reject_by_guardian(): void
    {
        $chatRequest = ChatRequest::factory()->pendingGuardian()->create();

        $chatRequest->rejectByGuardian('Not suitable');

        $this->assertEquals(ChatRequestStatus::Rejected, $chatRequest->status);
        $this->assertNotNull($chatRequest->guardian_reviewed_at);
        $this->assertEquals('rejected', $chatRequest->guardian_decision);
        $this->assertEquals('Not suitable', $chatRequest->guardian_rejection_reason);
    }

    public function test_set_firebase_conversation(): void
    {
        $chatRequest = ChatRequest::factory()->approved()->create();

        $chatRequest->setFirebaseConversation('conv_123');

        $this->assertEquals('conv_123', $chatRequest->firebase_conversation_id);
    }

    public function test_scopes(): void
    {
        ChatRequest::factory()->create(['status' => ChatRequestStatus::PendingFemale]);
        ChatRequest::factory()->create(['status' => ChatRequestStatus::PendingGuardian]);
        ChatRequest::factory()->approved()->create();
        ChatRequest::factory()->rejected()->create();

        $this->assertEquals(1, ChatRequest::pendingFemale()->count());
        $this->assertEquals(1, ChatRequest::pendingGuardian()->count());
        $this->assertEquals(1, ChatRequest::approved()->count());
    }

    public function test_status_is_cast_to_enum(): void
    {
        $chatRequest = ChatRequest::factory()->create();
        $this->assertInstanceOf(ChatRequestStatus::class, $chatRequest->status);
    }
}
