<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'class_session_id' => ClassSession::factory(),
            'student_id' => User::factory()->student(),
            'marked_by' => User::factory()->teacher(),
            'status' => AttendanceStatus::Present,
            'remarks' => null,
            'marked_at' => now(),
        ];
    }

    public function absent(): static
    {
        return $this->state(fn (): array => [
            'status' => AttendanceStatus::Absent,
        ]);
    }

    public function late(): static
    {
        return $this->state(fn (): array => [
            'status' => AttendanceStatus::Late,
        ]);
    }

    public function leave(): static
    {
        return $this->state(fn (): array => [
            'status' => AttendanceStatus::Leave,
        ]);
    }
}
