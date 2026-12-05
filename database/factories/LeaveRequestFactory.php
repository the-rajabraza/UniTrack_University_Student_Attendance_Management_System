<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\LeaveRequestStatus;
use App\Models\LeaveRequest;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveRequest>
 */
class LeaveRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $from = now()->addDays(2);

        return [
            'student_id' => User::factory()->student(),
            'section_id' => Section::factory(),
            'from_date' => $from->toDateString(),
            'to_date' => $from->copy()->addDay()->toDateString(),
            'reason' => 'Medical appointment scheduled at the university clinic.',
            'status' => LeaveRequestStatus::Pending,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'review_remarks' => null,
        ];
    }

    public function approved(?User $reviewer = null): static
    {
        return $this->state(fn (): array => [
            'status' => LeaveRequestStatus::Approved,
            'reviewed_by' => $reviewer?->getKey() ?? User::factory()->teacher(),
            'reviewed_at' => now(),
            'review_remarks' => 'Approved upon verification of medical documentation.',
        ]);
    }

    public function rejected(?User $reviewer = null): static
    {
        return $this->state(fn (): array => [
            'status' => LeaveRequestStatus::Rejected,
            'reviewed_by' => $reviewer?->getKey() ?? User::factory()->teacher(),
            'reviewed_at' => now(),
            'review_remarks' => 'Insufficient supporting reason provided for scheduled lab exam.',
        ]);
    }
}
