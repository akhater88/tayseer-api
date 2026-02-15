<?php

namespace Tests\Feature\Api;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    // ==================== Login ====================

    public function test_login_with_valid_credentials(): void
    {
        $user = $this->createMaleUser(['phone' => '+966501234567']);

        $response = $this->postJson('/api/v1/auth/login', [
            'phone' => '+966501234567',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'user',
                'token',
                'token_type',
            ])
            ->assertJson(['success' => true]);
    }

    public function test_login_with_wrong_password(): void
    {
        $user = $this->createMaleUser(['phone' => '+966501234567']);

        $response = $this->postJson('/api/v1/auth/login', [
            'phone' => '+966501234567',
            'password' => 'wrongpassword',
        ]);

        $response->assertUnauthorized()
            ->assertJson(['success' => false]);
    }

    public function test_login_with_nonexistent_phone(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'phone' => '+966509999999',
            'password' => 'password',
        ]);

        $response->assertUnauthorized();
    }

    public function test_login_banned_user(): void
    {
        $this->createMaleUser([
            'phone' => '+966501234567',
            'status' => UserStatus::Banned,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'phone' => '+966501234567',
            'password' => 'password',
        ]);

        $response->assertForbidden()
            ->assertJson(['success' => false]);
    }

    public function test_login_suspended_user(): void
    {
        $this->createMaleUser([
            'phone' => '+966501234567',
            'status' => UserStatus::Suspended,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'phone' => '+966501234567',
            'password' => 'password',
        ]);

        $response->assertForbidden();
    }

    public function test_login_validation(): void
    {
        $response = $this->postJson('/api/v1/auth/login', []);

        $response->assertUnprocessable();
    }

    // ==================== Logout ====================

    public function test_logout(): void
    {
        $user = $this->createMaleUser();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
                'Authorization' => 'Bearer ' . $token,
            ])
            ->postJson('/api/v1/auth/logout');

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_logout_unauthenticated(): void
    {
        $response = $this->postJson('/api/v1/auth/logout');

        $response->assertUnauthorized();
    }

    // ==================== Me ====================

    public function test_get_current_user(): void
    {
        $user = $this->createMaleUser();

        $response = $this->actingAs($user)
            ->getJson('/api/v1/me');

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'success',
                'user' => ['id', 'slug', 'username', 'gender'],
            ]);
    }

    public function test_get_current_user_unauthenticated(): void
    {
        $response = $this->getJson('/api/v1/me');

        $response->assertUnauthorized();
    }

    // ==================== Check Username ====================

    public function test_check_available_username(): void
    {
        $response = $this->getJson('/api/v1/auth/check-username?username=newuser');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'available' => true,
            ]);
    }

    public function test_check_taken_username(): void
    {
        User::factory()->create(['username' => 'takenuser']);

        $response = $this->getJson('/api/v1/auth/check-username?username=takenuser');

        $response->assertOk()
            ->assertJson([
                'available' => false,
            ]);
    }

    public function test_check_username_with_profanity(): void
    {
        $response = $this->getJson('/api/v1/auth/check-username?username=fuckuser');

        $response->assertUnprocessable()
            ->assertJson(['available' => false]);
    }

    public function test_check_username_with_invalid_format(): void
    {
        $response = $this->getJson('/api/v1/auth/check-username?username=user@name');

        $response->assertUnprocessable();
    }

    public function test_check_username_starting_with_dot(): void
    {
        $response = $this->getJson('/api/v1/auth/check-username?username=.username');

        $response->assertUnprocessable();
    }

    public function test_check_username_consecutive_dots(): void
    {
        $response = $this->getJson('/api/v1/auth/check-username?username=user..name');

        $response->assertUnprocessable();
    }

    public function test_check_username_too_short(): void
    {
        $response = $this->getJson('/api/v1/auth/check-username?username=ab');

        $response->assertUnprocessable();
    }
}
