<?php

namespace Tests\Feature\Api;

use App\Models\Favorite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_favorites(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        Favorite::factory()->create([
            'user_id' => $male->id,
            'favorited_user_id' => $female->id,
        ]);

        $response = $this->actingAs($male)
            ->getJson('/api/v1/favorites');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'meta' => ['total' => 1],
            ]);
    }

    public function test_add_to_favorites(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        $response = $this->actingAs($male)
            ->postJson('/api/v1/favorites', [
                'user_id' => $female->id,
            ]);

        $response->assertCreated()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('favorites', [
            'user_id' => $male->id,
            'favorited_user_id' => $female->id,
        ]);
    }

    public function test_cannot_favorite_self(): void
    {
        $user = $this->createMaleUser();

        $response = $this->actingAs($user)
            ->postJson('/api/v1/favorites', [
                'user_id' => $user->id,
            ]);

        $response->assertUnprocessable();
    }

    public function test_cannot_duplicate_favorite(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        Favorite::factory()->create([
            'user_id' => $male->id,
            'favorited_user_id' => $female->id,
        ]);

        $response = $this->actingAs($male)
            ->postJson('/api/v1/favorites', [
                'user_id' => $female->id,
            ]);

        $response->assertUnprocessable();
    }

    public function test_remove_from_favorites(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        Favorite::factory()->create([
            'user_id' => $male->id,
            'favorited_user_id' => $female->id,
        ]);

        $response = $this->actingAs($male)
            ->deleteJson("/api/v1/favorites/{$female->id}");

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $male->id,
            'favorited_user_id' => $female->id,
        ]);
    }

    public function test_remove_nonexistent_favorite(): void
    {
        $male = $this->createMaleUser();

        $response = $this->actingAs($male)
            ->deleteJson('/api/v1/favorites/99999');

        $response->assertNotFound();
    }

    public function test_favorites_unauthenticated(): void
    {
        $response = $this->getJson('/api/v1/favorites');
        $response->assertUnauthorized();
    }
}
