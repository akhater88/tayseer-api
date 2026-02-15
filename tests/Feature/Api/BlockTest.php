<?php

namespace Tests\Feature\Api;

use App\Models\Block;
use App\Models\Favorite;
use App\Models\Interest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlockTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_blocked_users(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        Block::factory()->create([
            'blocker_id' => $male->id,
            'blocked_id' => $female->id,
        ]);

        $response = $this->actingAs($male)
            ->getJson('/api/v1/blocks');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'meta' => ['total' => 1],
            ]);
    }

    public function test_block_user(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        $response = $this->actingAs($male)
            ->postJson('/api/v1/blocks', [
                'user_id' => $female->id,
            ]);

        $response->assertCreated()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('blocks', [
            'blocker_id' => $male->id,
            'blocked_id' => $female->id,
        ]);
    }

    public function test_cannot_block_self(): void
    {
        $user = $this->createMaleUser();

        $response = $this->actingAs($user)
            ->postJson('/api/v1/blocks', [
                'user_id' => $user->id,
            ]);

        $response->assertUnprocessable();
    }

    public function test_cannot_block_already_blocked_user(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        Block::factory()->create([
            'blocker_id' => $male->id,
            'blocked_id' => $female->id,
        ]);

        $response = $this->actingAs($male)
            ->postJson('/api/v1/blocks', [
                'user_id' => $female->id,
            ]);

        $response->assertUnprocessable();
    }

    public function test_blocking_removes_from_favorites(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        Favorite::factory()->create([
            'user_id' => $male->id,
            'favorited_user_id' => $female->id,
        ]);

        $this->actingAs($male)
            ->postJson('/api/v1/blocks', [
                'user_id' => $female->id,
            ]);

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $male->id,
            'favorited_user_id' => $female->id,
        ]);
    }

    public function test_blocking_withdraws_pending_interests(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        $interest = Interest::factory()->create([
            'sender_id' => $male->id,
            'receiver_id' => $female->id,
            'status' => 'pending',
        ]);

        $this->actingAs($male)
            ->postJson('/api/v1/blocks', [
                'user_id' => $female->id,
            ]);

        $interest->refresh();
        $this->assertEquals('withdrawn', $interest->status->value);
    }

    public function test_unblock_user(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        Block::factory()->create([
            'blocker_id' => $male->id,
            'blocked_id' => $female->id,
        ]);

        $response = $this->actingAs($male)
            ->deleteJson("/api/v1/blocks/{$female->id}");

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('blocks', [
            'blocker_id' => $male->id,
            'blocked_id' => $female->id,
        ]);
    }

    public function test_unblock_non_blocked_user(): void
    {
        $male = $this->createMaleUser();

        $response = $this->actingAs($male)
            ->deleteJson('/api/v1/blocks/99999');

        $response->assertNotFound();
    }

    public function test_blocks_unauthenticated(): void
    {
        $response = $this->getJson('/api/v1/blocks');
        $response->assertUnauthorized();
    }
}
