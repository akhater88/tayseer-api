<?php

namespace Database\Factories;

use App\Enums\BodyType;
use App\Enums\EducationLevel;
use App\Enums\MaritalStatus;
use App\Enums\PrayerLevel;
use App\Enums\ReligiousLevel;
use App\Enums\SkinColor;
use App\Enums\Smoking;
use App\Models\City;
use App\Models\Country;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\UserProfile>
 */
class UserProfileFactory extends Factory
{
    protected $model = UserProfile::class;

    public function definition(): array
    {
        $country = Country::first() ?? Country::create([
            'name_ar' => 'المملكة العربية السعودية',
            'name_en' => 'Saudi Arabia',
            'code' => 'SA',
            'phone_code' => '+966',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $city = City::where('country_id', $country->id)->first() ?? City::create([
            'country_id' => $country->id,
            'name_ar' => 'الرياض',
            'name_en' => 'Riyadh',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        return [
            'user_id' => User::factory(),
            'full_name' => fake()->name(),
            'date_of_birth' => fake()->dateTimeBetween('-40 years', '-18 years'),
            'country_id' => $country->id,
            'city_id' => $city->id,
            'marital_status' => fake()->randomElement(MaritalStatus::cases()),
            'number_of_children' => fake()->numberBetween(0, 5),
            'height_cm' => fake()->numberBetween(150, 200),
            'weight_kg' => fake()->numberBetween(50, 120),
            'skin_color' => fake()->randomElement(SkinColor::cases()),
            'body_type' => fake()->randomElement(BodyType::cases()),
            'religious_level' => fake()->randomElement(ReligiousLevel::cases()),
            'prayer_level' => fake()->randomElement(PrayerLevel::cases()),
            'smoking' => fake()->randomElement(Smoking::cases()),
            'education_level' => fake()->randomElement(EducationLevel::cases()),
            'job_title' => fake()->jobTitle(),
            'about_me' => fake()->realText(200),
            'partner_preferences' => fake()->realText(150),
            'profile_completion' => 80,
        ];
    }

    public function complete(): static
    {
        return $this->state(fn () => [
            'profile_completion' => 100,
        ]);
    }

    public function incomplete(): static
    {
        return $this->state(fn () => [
            'date_of_birth' => null,
            'about_me' => null,
            'partner_preferences' => null,
            'profile_completion' => 30,
        ]);
    }
}
