<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\Models\Section;
use App\Notifications\AttendanceShortageNotification;
use App\Repositories\Contracts\EnrollmentRepositoryInterface;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Evaluates real-time `< 75.00%` attendance shortage standing after attendance writes
 * or approved leave syncs, dispatching Email-only alerts strictly to students who have
 * an email address on file while honoring per-enrollment cooldown windows.
 */
final readonly class ShortageDetectionService
{
    public function __construct(
        private EnrollmentRepositoryInterface $enrollmentRepository,
        private AttendanceCalculationService $calculationService,
    ) {}

    /**
     * Evaluate affected students in a section using one grouped SQL aggregation query.
     *
     * @param  list<int>                                                                          $studentIds
     * @return array{notified: int, skipped_no_email: int, skipped_cooldown: int, recovered: int}
     */
    public function evaluateForSectionStudents(Section $section, array $studentIds): array
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $studentIds)));

        $stats = [
            'notified' => 0,
            'skipped_no_email' => 0,
            'skipped_cooldown' => 0,
            'recovered' => 0,
        ];

        if ($uniqueIds === []) {
            return $stats;
        }

        $section->loadMissing(['course', 'semester', 'teacher']);
        $enrollments = $this->enrollmentRepository->getActiveBySectionAndStudents($section->id, $uniqueIds);

        if ($enrollments->isEmpty()) {
            return $stats;
        }

        $activeStudentIds = $enrollments->pluck('student_id')->map(static fn (mixed $id): int => (int) $id)->all();
        $summaries = $this->calculationService->summarizeStudentsInSection($section->id, $activeStudentIds);

        $alertsEnabled = (bool) config('unitrack.notifications.send_email_alerts', true);
        $cooldownHours = max(1, (int) config('unitrack.notifications.shortage_cooldown_hours', 24));
        $now = now();

        foreach ($enrollments as $enrollment) {
            $summary = $summaries[$enrollment->student_id] ?? null;

            // Zero-session students are never flagged as short.
            if ($summary === null || $summary->totalSessions === 0) {
                continue;
            }

            // Student recovered >= threshold: clear cooldown so future drops alert promptly.
            if (! $summary->isShortage) {
                if ($enrollment->last_shortage_notified_at !== null) {
                    $this->enrollmentRepository->updateShortageNotifiedAt($enrollment, null);
                    $stats['recovered']++;
                }

                continue;
            }

            $student = $enrollment->student;

            // Strict Email-Only Guard: silently skip users without an email without stamping cooldown.
            if (! $student->hasNotificationEmail()) {
                $stats['skipped_no_email']++;

                continue;
            }

            if (! $alertsEnabled) {
                continue;
            }

            // Enforce per-enrollment cooldown to avoid duplicate email fatigue.
            if (
                $enrollment->last_shortage_notified_at !== null
                && $enrollment->last_shortage_notified_at->copy()->addHours($cooldownHours)->isFuture()
            ) {
                $stats['skipped_cooldown']++;

                continue;
            }

            try {
                $student->notify(new AttendanceShortageNotification($section, $summary));
                $this->enrollmentRepository->updateShortageNotifiedAt($enrollment, $now);
                $stats['notified']++;
            } catch (Throwable $exception) {
                Log::warning('Failed to dispatch attendance shortage email notification.', [
                    'section_id' => $section->id,
                    'student_id' => $student->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return $stats;
    }
}
