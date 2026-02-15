<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_enums(): void
    {
        $response = $this->getJson('/api/v1/lookups/enums');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'gender',
                    'marital_status',
                    'religious_level',
                    'education_level',
                ],
            ]);
    }

    public function test_get_countries(): void
    {
        // Seed data first
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\CountrySeeder']);

        $response = $this->getJson('/api/v1/lookups/countries');

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_get_nationalities(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\NationalitySeeder']);

        $response = $this->getJson('/api/v1/lookups/nationalities');

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_get_work_fields(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\WorkFieldSeeder']);

        $response = $this->getJson('/api/v1/lookups/work-fields');

        $response->assertOk()
            ->assertJson(['success' => true]);
    }
}
