<?php

namespace Tests\Unit\Models;

use App\Models\GuardianInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuardianInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_generate_code(): void
    {
        $code = GuardianInvitation::generateCode();

        $this->assertEquals(8, strlen($code));
        $this->assertEquals(strtoupper($code), $code);
    }

    public function test_is_expired(): void
    {
        $validInvitation = GuardianInvitation::factory()->create();
        $expiredInvitation = GuardianInvitation::factory()->expired()->create();

        $this->assertFalse($validInvitation->isExpired());
        $this->assertTrue($expiredInvitation->isExpired());
    }

    public function test_status_helpers(): void
    {
        $pending = GuardianInvitation::factory()->create();
        $sent = GuardianInvitation::factory()->sent()->create();
        $accepted = GuardianInvitation::factory()->accepted()->create();

        $this->assertTrue($pending->isPending());
        $this->assertFalse($pending->isSent());
        $this->assertTrue($sent->isSent());
        $this->assertTrue($accepted->isAccepted());
    }

    public function test_mark_as_sent(): void
    {
        $invitation = GuardianInvitation::factory()->create();
        $invitation->markAsSent();

        $this->assertEquals('sent', $invitation->status);
        $this->assertNotNull($invitation->sent_at);
    }

    public function test_mark_as_accepted(): void
    {
        $invitation = GuardianInvitation::factory()->create();
        $invitation->markAsAccepted();

        $this->assertEquals('accepted', $invitation->status);
    }

    public function test_find_by_code(): void
    {
        $invitation = GuardianInvitation::factory()->create();

        $found = GuardianInvitation::findByCode($invitation->invitation_code);
        $this->assertNotNull($found);
        $this->assertEquals($invitation->id, $found->id);
    }

    public function test_find_by_code_returns_null_for_expired(): void
    {
        $invitation = GuardianInvitation::factory()->expired()->create();

        $found = GuardianInvitation::findByCode($invitation->invitation_code);
        $this->assertNull($found);
    }

    public function test_find_by_code_returns_null_for_accepted(): void
    {
        $invitation = GuardianInvitation::factory()->accepted()->create();

        $found = GuardianInvitation::findByCode($invitation->invitation_code);
        $this->assertNull($found);
    }

    public function test_scope_valid(): void
    {
        GuardianInvitation::factory()->create(); // pending & not expired
        GuardianInvitation::factory()->sent()->create(); // sent & not expired
        GuardianInvitation::factory()->expired()->create(); // expired
        GuardianInvitation::factory()->accepted()->create(); // accepted

        $this->assertEquals(2, GuardianInvitation::valid()->count());
    }
}
