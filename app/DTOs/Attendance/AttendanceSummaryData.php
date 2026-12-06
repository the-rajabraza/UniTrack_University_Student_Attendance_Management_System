<?php

declare(strict_types=1);

namespace App\DTOs\Attendance;

/**
 * Immutable attendance summary metrics for a student within a course section
 * (or aggregated across multiple sections).
 *
 * When `$totalSessions === 0`, `$percentage` is `null` and `$isShortage` is `false`
 * so newly enrolled students are never falsely flagged below the 75% threshold.
 */
final readonly class AttendanceSummaryData
{
    public function __construct(
        public int $totalSessions,
        public int $presentCount,
        public int $lateCount,
        public int $leaveCount,
        public int $absentCount,
        public int $creditedCount,
        public ?float $percentage,
        public float $threshold,
        public bool $isShortage,
        public int $classesNeededToRecover,
        public int $safeAbsenceBuffer,
    ) {}

    /**
     * Format percentage for tabular UI display (`—` when zero sessions exist).
     */
    public function formattedPercentage(): string
    {
        if ($this->percentage === null) {
            return '—';
        }

        return number_format($this->percentage, 2) . '%';
    }
}
