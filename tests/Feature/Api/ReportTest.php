<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_submit_report(): void
    {
        $male = $this->createMaleUser();
        $female = $this->createFemaleUser();

        $response = $this->actingAs($male)
            ->postJson('/api/v1/reports', [
                'user_id' => $female->id,
                'reason' => 'fake_profile',
                'description' => 'This profile seems fake',
            ]);

        $response->assertCreated()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('reports', [
            'reporter_id' => $male->id,
            'reported_user_id' => $female->id,
            'reason' => 'fake_profile',
            'status' => 'pending',
        ]);
    }

    public function test_report_unauthenticated(): void
    {
        $response = $this->postJson('/api/v1/reports', [
            'user_id' => 1,
            'reason' => 'fake_profile',
        ]);

        $response->assertUnauthorized();
    }
}
