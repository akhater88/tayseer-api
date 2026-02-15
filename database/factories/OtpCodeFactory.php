<?php

namespace Database\Factories;

use App\Models\OtpCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OtpCode>
 */
class OtpCodeFactory extends Factory
{
    protected $model = OtpCode::class;

    public function definition(): array
    {
        return [
            'phone' => fake()->numerify('+966#########'),
            'code' => str_pad((string) fake()->numberBetween(0, 999999), 6, '0', STR_PAD_LEFT),
            'purpose' => 'registration',
            'attempts' => 0,
            'is_used' => false,
            'expires_at' => now()->addMinutes(5),
            'created_at' => now(),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'expires_at' => now()->subMinutes(1),
        ]);
    }

    public function used(): static
    {
        return $this->state(fn () => ['is_used' => true]);
    }

    public function maxAttempts(): static
    {
        return $this->state(fn () => ['attempts' => 3]);
    }

    public function forLogin(): static
    {
        return $this->state(fn () => ['purpose' => 'login']);
    }
}
