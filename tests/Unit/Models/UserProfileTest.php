<?php

namespace Tests\Unit\Models;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculates_age_from_date_of_birth(): void
    {
        $user = User::factory()->create();
        $profile = UserProfile::factory()->create([
            'user_id' => $user->id,
            'date_of_birth' => now()->subYears(25)->format('Y-m-d'),
        ]);

        $this->assertEquals(25, $profile->getAge());
    }

    public function test_get_age_via_user(): void
    {
        $user = User::factory()->create();
        UserProfile::factory()->create([
            'user_id' => $user->id,
            'date_of_birth' => now()->subYears(30)->format('Y-m-d'),
        ]);

        $user->refresh();
        $this->assertEquals(30, $user->getAge());
    }

    public function test_calculates_profile_completion_with_optional_fields_empty(): void
    {
        $user = User::factory()->create();
        $profile = UserProfile::factory()->create([
            'user_id' => $user->id,
            'nationality_id' => null,
            'about_me' => null,
            'height_cm' => null,
            'education_level' => null,
            'job_title' => null,
            'partner_preferences' => null,
        ]);

        $completion = $profile->calculateCompletion();
        // Required fields (dob=10, country=10, city=10, marital=10, religious=10, prayer=10) = 60
        $this->assertEquals(60, $completion);
    }

    public function test_full_completion(): void
    {
        $user = User::factory()->create();
        $nationality = \App\Models\Nationality::create([
            'name_ar' => 'سعودي',
            'name_en' => 'Saudi',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $profile = UserProfile::factory()->create([
            'user_id' => $user->id,
            'nationality_id' => $nationality->id,
            'about_me' => 'Some text about me',
            'height_cm' => 175,
            'education_level' => 'bachelors',
            'job_title' => 'Engineer',
            'partner_preferences' => 'My preferences',
        ]);

        $this->assertEquals(100, $profile->calculateCompletion());
    }

    public function test_completion_capped_at_100(): void
    {
        $user = User::factory()->create();
        $profile = UserProfile::factory()->create([
            'user_id' => $user->id,
        ]);

        $completion = $profile->calculateCompletion();
        $this->assertLessThanOrEqual(100, $completion);
    }

    public function test_update_completion(): void
    {
        $user = User::factory()->create();
        $profile = UserProfile::factory()->create([
            'user_id' => $user->id,
            'profile_completion' => 0,
            'about_me' => 'Some text about me',
        ]);

        $profile->updateCompletion();
        $profile->refresh();

        $this->assertGreaterThan(0, $profile->profile_completion);
    }

    public function test_full_name_is_hidden(): void
    {
        $user = User::factory()->create();
        $profile = UserProfile::factory()->create([
            'user_id' => $user->id,
            'full_name' => 'Ahmed Mohammed',
        ]);

        $array = $profile->toArray();
        $this->assertArrayNotHasKey('full_name', $array);
    }

    public function test_belongs_to_user(): void
    {
        $user = User::factory()->create();
        $profile = UserProfile::factory()->create(['user_id' => $user->id]);

        $this->assertEquals($user->id, $profile->user->id);
    }

    public function test_belongs_to_country_and_city(): void
    {
        $user = User::factory()->create();
        $profile = UserProfile::factory()->create(['user_id' => $user->id]);

        $this->assertNotNull($profile->country);
        $this->assertNotNull($profile->city);
    }
}
