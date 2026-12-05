<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AttendanceAuditAction;
use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceAudit>
 */
class AttendanceAuditFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'attendance_id' => Attendance::factory(),
            'changed_by' => User::factory()->teacher(),
            'action' => AttendanceAuditAction::Created,
            'old_status' => null,
            'new_status' => AttendanceStatus::Present,
            'reason' => null,
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ];
    }
}
