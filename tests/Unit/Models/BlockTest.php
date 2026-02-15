<?php

namespace Tests\Unit\Models;

use App\Models\Block;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlockTest extends TestCase
{
    use RefreshDatabase;

    public function test_exists_between(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();

        Block::factory()->create([
            'blocker_id' => $user1->id,
            'blocked_id' => $user2->id,
        ]);

        $this->assertTrue(Block::existsBetween($user1, $user2));
        $this->assertTrue(Block::existsBetween($user2, $user1)); // bidirectional check
        $this->assertFalse(Block::existsBetween($user1, $user3));
    }

    public function test_belongs_to_blocker_and_blocked(): void
    {
        $blocker = User::factory()->create();
        $blocked = User::factory()->create();

        $block = Block::factory()->create([
            'blocker_id' => $blocker->id,
            'blocked_id' => $blocked->id,
        ]);

        $this->assertEquals($blocker->id, $block->blocker->id);
        $this->assertEquals($blocked->id, $block->blocked->id);
    }
}
