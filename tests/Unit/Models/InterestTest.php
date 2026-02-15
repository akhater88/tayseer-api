<?php

namespace Tests\Unit\Models;

use App\Enums\InterestStatus;
use App\Models\Interest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterestTest extends TestCase
{
    use RefreshDatabase;

    public function test_is_pending(): void
    {
        $interest = Interest::factory()->create();
        $this->assertTrue($interest->isPending());
        $this->assertFalse($interest->isAccepted());
    }

    public function test_accept(): void
    {
        $interest = Interest::factory()->create();
        $interest->accept();

        $this->assertEquals(InterestStatus::Accepted, $interest->status);
        $this->assertNotNull($interest->responded_at);
    }

    public function test_decline(): void
    {
        $interest = Interest::factory()->create();
        $interest->decline();

        $this->assertEquals(InterestStatus::Declined, $interest->status);
        $this->assertNotNull($interest->responded_at);
    }

    public function test_withdraw(): void
    {
        $interest = Interest::factory()->create();
        $interest->withdraw();

        $this->assertEquals(InterestStatus::Withdrawn, $interest->status);
    }

    public function test_scope_pending(): void
    {
        Interest::factory()->create();
        Interest::factory()->accepted()->create();
        Interest::factory()->declined()->create();

        $this->assertEquals(1, Interest::pending()->count());
    }

    public function test_scope_accepted(): void
    {
        Interest::factory()->create();
        Interest::factory()->accepted()->create();

        $this->assertEquals(1, Interest::accepted()->count());
    }

    public function test_belongs_to_sender_and_receiver(): void
    {
        $sender = User::factory()->male()->create();
        $receiver = User::factory()->female()->create();
        $interest = Interest::factory()->create([
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
        ]);

        $this->assertEquals($sender->id, $interest->sender->id);
        $this->assertEquals($receiver->id, $interest->receiver->id);
    }

    public function test_status_is_cast_to_enum(): void
    {
        $interest = Interest::factory()->create();
        $this->assertInstanceOf(InterestStatus::class, $interest->status);
    }
}
