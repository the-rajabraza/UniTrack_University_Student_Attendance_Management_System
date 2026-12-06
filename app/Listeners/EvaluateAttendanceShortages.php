<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\AttendanceRecorded;
use App\Services\Attendance\ShortageDetectionService;

/**
 * Listens to `AttendanceRecorded` and evaluates `< 75.00%` email-only shortage alerts
 * for affected students after the attendance DB transaction has committed.
 */
final readonly class EvaluateAttendanceShortages
{
    public function __construct(
        private ShortageDetectionService $shortageDetectionService,
    ) {}

    public function handle(AttendanceRecorded $event): void
    {
        $event->session->loadMissing('section');

        $this->shortageDetectionService->evaluateForSectionStudents(
            section: $event->session->section,
            studentIds: $event->affectedStudentIds,
        );
    }
}
