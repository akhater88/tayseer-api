<?php

namespace Database\Factories;

use App\Enums\GuardianRelationship;
use App\Models\GuardianInvitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\GuardianInvitation>
 */
class GuardianInvitationFactory extends Factory
{
    protected $model = GuardianInvitation::class;

    public function definition(): array
    {
        return [
            'female_user_id' => User::factory()->female(),
            'guardian_name' => fake()->name('male'),
            'guardian_phone' => fake()->numerify('+966#########'),
            'relationship' => fake()->randomElement(GuardianRelationship::cases()),
            'invitation_code' => strtoupper(Str::random(8)),
            'status' => 'pending',
            'expires_at' => now()->addDays(30),
            'created_at' => now(),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'expires_at' => now()->subDay(),
        ]);
    }

    public function sent(): static
    {
        return $this->state(fn () => [
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    public function accepted(): static
    {
        return $this->state(fn () => ['status' => 'accepted']);
    }
}
