<?php

namespace Database\Factories;

use App\Models\UserMatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\UserMatch>
 */
class UserMatchFactory extends Factory
{
    protected $model = UserMatch::class;

    public function definition(): array
    {
        return [
            'user_1_id' => User::factory(),
            'user_2_id' => User::factory(),
            'matched_at' => now(),
            'status' => 'active',
        ];
    }

    public function ended(): static
    {
        return $this->state(fn () => ['status' => 'ended']);
    }
}
