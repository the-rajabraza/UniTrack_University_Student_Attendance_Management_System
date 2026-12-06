<?php

declare(strict_types=1);

namespace App\DTOs\Attendance;

/**
 * Immutable payload encapsulating a full section attendance sheet submission.
 */
final readonly class BulkAttendanceData
{
    /**
     * @param list<AttendanceRecordInput> $records
     */
    public function __construct(
        public int $sessionId,
        public array $records,
        public ?string $reason = null,
        public ?string $ipAddress = null,
    ) {}
}
