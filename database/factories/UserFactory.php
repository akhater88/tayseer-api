<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'phone' => fake()->unique()->numerify('+966#########'),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'gender' => fake()->randomElement(Gender::cases()),
            'user_type' => UserType::Member,
            'status' => UserStatus::Active,
            'is_convert' => false,
            'phone_verified_at' => now(),
            'last_online_at' => now(),
        ];
    }

    public function male(): static
    {
        return $this->state(fn () => ['gender' => Gender::Male]);
    }

    public function female(): static
    {
        return $this->state(fn () => ['gender' => Gender::Female]);
    }

    public function guardian(): static
    {
        return $this->state(fn () => [
            'user_type' => UserType::Guardian,
            'gender' => Gender::Male,
        ]);
    }

    public function convert(): static
    {
        return $this->state(fn () => ['is_convert' => true]);
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => UserStatus::Pending]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => UserStatus::Suspended]);
    }

    public function banned(): static
    {
        return $this->state(fn () => ['status' => UserStatus::Banned]);
    }

    public function offline(): static
    {
        return $this->state(fn () => ['last_online_at' => now()->subHours(2)]);
    }
}
