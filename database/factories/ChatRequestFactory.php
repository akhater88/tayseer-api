<?php

namespace Database\Factories;

use App\Enums\ChatRequestStatus;
use App\Models\ChatRequest;
use App\Models\UserMatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ChatRequest>
 */
class ChatRequestFactory extends Factory
{
    protected $model = ChatRequest::class;

    public function definition(): array
    {
        return [
            'match_id' => UserMatch::factory(),
            'requester_id' => User::factory(),
            'receiver_id' => User::factory(),
            'status' => ChatRequestStatus::PendingFemale,
        ];
    }

    public function pendingGuardian(): static
    {
        return $this->state(fn () => [
            'status' => ChatRequestStatus::PendingGuardian,
            'guardian_id' => User::factory()->guardian(),
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => ChatRequestStatus::Approved,
            'guardian_reviewed_at' => now(),
            'guardian_decision' => 'approved',
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => [
            'status' => ChatRequestStatus::Rejected,
            'guardian_reviewed_at' => now(),
            'guardian_decision' => 'rejected',
        ]);
    }
}
