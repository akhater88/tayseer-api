<?php

namespace Database\Factories;

use App\Enums\InterestStatus;
use App\Models\Interest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Interest>
 */
class InterestFactory extends Factory
{
    protected $model = Interest::class;

    public function definition(): array
    {
        return [
            'sender_id' => User::factory(),
            'receiver_id' => User::factory(),
            'message' => fake()->optional()->sentence(),
            'status' => InterestStatus::Pending,
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn () => [
            'status' => InterestStatus::Accepted,
            'responded_at' => now(),
        ]);
    }

    public function declined(): static
    {
        return $this->state(fn () => [
            'status' => InterestStatus::Declined,
            'responded_at' => now(),
        ]);
    }

    public function withdrawn(): static
    {
        return $this->state(fn () => [
            'status' => InterestStatus::Withdrawn,
        ]);
    }
}
