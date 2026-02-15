<?php

namespace Tests\Feature\Api;

use App\Enums\InterestStatus;
use App\Models\Block;
use App\Models\Interest;
use App\Models\UserMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterestTest extends TestCase
{
    use RefreshDatabase;

    // ==================== Send Interest ====================

    public function test_send_interest(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        $response = $this->actingAs($male)
            ->postJson('/api/v1/interests', [
                'receiver_id' => $female->id,
            ]);

        $response->assertCreated()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('interests', [
            'sender_id' => $male->id,
            'receiver_id' => $female->id,
            'status' => 'pending',
        ]);
    }

    public function test_send_interest_with_message(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        $response = $this->actingAs($male)
            ->postJson('/api/v1/interests', [
                'receiver_id' => $female->id,
                'message' => 'السلام عليكم',
            ]);

        $response->assertCreated();

        $this->assertDatabaseHas('interests', [
            'sender_id' => $male->id,
            'receiver_id' => $female->id,
            'message' => 'السلام عليكم',
        ]);
    }

    public function test_cannot_send_interest_to_self(): void
    {
        $user = $this->createMaleUser();

        $response = $this->actingAs($user)
            ->postJson('/api/v1/interests', [
                'receiver_id' => $user->id,
            ]);

        $response->assertUnprocessable()
            ->assertJson(['success' => false]);
    }

    public function test_cannot_send_interest_to_same_gender(): void
    {
        $male1 = $this->createMaleUser();
        $male2 = $this->createMaleUser();

        $response = $this->actingAs($male1)
            ->postJson('/api/v1/interests', [
                'receiver_id' => $male2->id,
            ]);

        $response->assertUnprocessable()
            ->assertJson(['success' => false]);
    }

    public function test_cannot_send_interest_to_blocked_user(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        Block::factory()->create([
            'blocker_id' => $male->id,
            'blocked_id' => $female->id,
        ]);

        $response = $this->actingAs($male)
            ->postJson('/api/v1/interests', [
                'receiver_id' => $female->id,
            ]);

        $response->assertUnprocessable();
    }

    public function test_cannot_send_duplicate_interest(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        Interest::factory()->create([
            'sender_id' => $male->id,
            'receiver_id' => $female->id,
        ]);

        $response = $this->actingAs($male)
            ->postJson('/api/v1/interests', [
                'receiver_id' => $female->id,
            ]);

        $response->assertUnprocessable();
    }

    public function test_cannot_send_interest_when_match_exists(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        UserMatch::factory()->create([
            'user_1_id' => $male->id,
            'user_2_id' => $female->id,
        ]);

        $response = $this->actingAs($male)
            ->postJson('/api/v1/interests', [
                'receiver_id' => $female->id,
            ]);

        $response->assertUnprocessable();
    }

    public function test_send_interest_unauthenticated(): void
    {
        $female = $this->createFemaleUser();

        $response = $this->postJson('/api/v1/interests', [
            'receiver_id' => $female->id,
        ]);

        $response->assertUnauthorized();
    }

    // ==================== Get Sent Interests ====================

    public function test_get_sent_interests(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        Interest::factory()->create([
            'sender_id' => $male->id,
            'receiver_id' => $female->id,
        ]);

        $response = $this->actingAs($male)
            ->getJson('/api/v1/interests/sent');

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'success',
                'data',
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);
    }

    // ==================== Get Received Interests ====================

    public function test_get_received_interests(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        Interest::factory()->create([
            'sender_id' => $male->id,
            'receiver_id' => $female->id,
        ]);

        $response = $this->actingAs($female)
            ->getJson('/api/v1/interests/received');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'meta' => ['total' => 1],
            ]);
    }

    public function test_filter_received_interests_by_status(): void
    {
        $male1 = $this->createMaleUser();
        $male2 = $this->createMaleUser();
        $female = $this->createFemaleUser();

        Interest::factory()->create([
            'sender_id' => $male1->id,
            'receiver_id' => $female->id,
            'status' => InterestStatus::Pending,
        ]);

        Interest::factory()->accepted()->create([
            'sender_id' => $male2->id,
            'receiver_id' => $female->id,
        ]);

        $response = $this->actingAs($female)
            ->getJson('/api/v1/interests/received?status=pending');

        $response->assertOk()
            ->assertJson(['meta' => ['total' => 1]]);
    }

    // ==================== Respond to Interest ====================

    public function test_accept_interest(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        $interest = Interest::factory()->create([
            'sender_id' => $male->id,
            'receiver_id' => $female->id,
        ]);

        $response = $this->actingAs($female)
            ->putJson("/api/v1/interests/{$interest->id}/respond", [
                'action' => 'accept',
            ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $interest->refresh();
        $this->assertEquals(InterestStatus::Accepted, $interest->status);
    }

    public function test_decline_interest(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        $interest = Interest::factory()->create([
            'sender_id' => $male->id,
            'receiver_id' => $female->id,
        ]);

        $response = $this->actingAs($female)
            ->putJson("/api/v1/interests/{$interest->id}/respond", [
                'action' => 'decline',
            ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $interest->refresh();
        $this->assertEquals(InterestStatus::Declined, $interest->status);
    }

    public function test_cannot_respond_to_own_interest(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        $interest = Interest::factory()->create([
            'sender_id' => $male->id,
            'receiver_id' => $female->id,
        ]);

        $response = $this->actingAs($male)
            ->putJson("/api/v1/interests/{$interest->id}/respond", [
                'action' => 'accept',
            ]);

        $response->assertUnprocessable();
    }

    public function test_cannot_respond_to_already_responded_interest(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        $interest = Interest::factory()->accepted()->create([
            'sender_id' => $male->id,
            'receiver_id' => $female->id,
        ]);

        $response = $this->actingAs($female)
            ->putJson("/api/v1/interests/{$interest->id}/respond", [
                'action' => 'decline',
            ]);

        $response->assertUnprocessable();
    }

    // ==================== Withdraw Interest ====================

    public function test_withdraw_interest(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        $interest = Interest::factory()->create([
            'sender_id' => $male->id,
            'receiver_id' => $female->id,
        ]);

        $response = $this->actingAs($male)
            ->deleteJson("/api/v1/interests/{$interest->id}");

        $response->assertOk()
            ->assertJson(['success' => true]);

        $interest->refresh();
        $this->assertEquals(InterestStatus::Withdrawn, $interest->status);
    }

    public function test_cannot_withdraw_others_interest(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        $interest = Interest::factory()->create([
            'sender_id' => $male->id,
            'receiver_id' => $female->id,
        ]);

        $response = $this->actingAs($female)
            ->deleteJson("/api/v1/interests/{$interest->id}");

        $response->assertUnprocessable();
    }

    public function test_cannot_withdraw_accepted_interest(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        $interest = Interest::factory()->accepted()->create([
            'sender_id' => $male->id,
            'receiver_id' => $female->id,
        ]);

        $response = $this->actingAs($male)
            ->deleteJson("/api/v1/interests/{$interest->id}");

        $response->assertUnprocessable();
    }

    // ==================== Mutual Interest Creates Match ====================

    public function test_mutual_accept_creates_match(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        // Male sends interest to female and female accepts
        $interest1 = Interest::factory()->accepted()->create([
            'sender_id' => $male->id,
            'receiver_id' => $female->id,
        ]);

        // Female sends interest to male
        $interest2 = Interest::factory()->create([
            'sender_id' => $female->id,
            'receiver_id' => $male->id,
        ]);

        // Male accepts female's interest -> should create match
        $response = $this->actingAs($male)
            ->putJson("/api/v1/interests/{$interest2->id}/respond", [
                'action' => 'accept',
            ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('matches', [
            'status' => 'active',
        ]);
    }
}
