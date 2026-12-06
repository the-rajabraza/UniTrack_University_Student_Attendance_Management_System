<?php

declare(strict_types=1);

namespace App\DTOs\Attendance;

use App\Enums\AttendanceStatus;

/**
 * Immutable per-student status payload within a bulk attendance submission.
 */
final readonly class AttendanceRecordInput
{
    public function __construct(
        public int $studentId,
        public AttendanceStatus $status,
        public ?string $remarks = null,
    ) {}
}
