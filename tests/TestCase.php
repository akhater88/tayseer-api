<?php

namespace Tests;

use App\Enums\ReligiousLevel;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function createMaleUser(array $attributes = []): User
    {
        $user = User::factory()->male()->create($attributes);
        $user->profile()->create(UserProfile::factory()->make([
            'user_id' => $user->id,
            'religious_level' => ReligiousLevel::Religious,
        ])->toArray());

        return $user->fresh('profile');
    }

    protected function createFemaleUser(array $attributes = []): User
    {
        $user = User::factory()->female()->create($attributes);
        $user->profile()->create(UserProfile::factory()->make([
            'user_id' => $user->id,
            'religious_level' => ReligiousLevel::Religious,
        ])->toArray());

        return $user->fresh('profile');
    }

    protected function createGuardianUser(array $attributes = []): User
    {
        $user = User::factory()->guardian()->create($attributes);
        $user->profile()->create([
            'full_name' => fake()->name('male'),
        ]);

        return $user->fresh('profile');
    }
}
