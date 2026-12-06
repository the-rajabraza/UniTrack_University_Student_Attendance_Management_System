<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\DTOs\Attendance\AttendanceSummaryData;
use App\Exceptions\AttendanceEditWindowExpiredException;
use App\Exceptions\InvalidDomainTransitionException;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;
use App\Repositories\Contracts\ClassSessionRepositoryInterface;
use App\Repositories\Contracts\EnrollmentRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Repositories\Contracts\SemesterRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Orchestrates lecture/lab ClassSession scheduling, slot collision prevention,
 * semester date-window validation, and Administrator manual lock toggles.
 */
final readonly class ClassSessionService
{
    public function __construct(
        private ClassSessionRepositoryInterface $classSessionRepository,
        private SectionRepositoryInterface $sectionRepository,
        private SemesterRepositoryInterface $semesterRepository,
        private EnrollmentRepositoryInterface $enrollmentRepository,
        private AttendanceCalculationService $calculationService,
    ) {}

    /**
     * Gather assigned active sections and semester filter catalogs for a Teacher.
     *
     * @return array{
     *     sections: Collection<int, Section>,
     *     semesters: Collection<int, Semester>,
     *     currentSemester: Semester|null
     * }
     */
    public function getTeacherSectionsOverview(int $teacherId, ?int $semesterId = null): array
    {
        return [
            'sections' => $this->sectionRepository->getAssignedToTeacher($teacherId, $semesterId),
            'semesters' => $this->semesterRepository->getAllOrdered(),
            'currentSemester' => $this->semesterRepository->getCurrent(),
        ];
    }

    /**
     * Load section detail relations, chronological session timeline, and active student standings.
     *
     * @return array{
     *     section: Section,
     *     sessions: Collection<int, ClassSession>,
     *     activeRoster: Collection<int, Enrollment>,
     *     studentSummaries: array<int, AttendanceSummaryData>
     * }
     */
    public function getSectionDetailWithTimeline(Section $section): array
    {
        $loadedSection = $this->sectionRepository->loadDetailRelations($section);
        $sessions = $this->classSessionRepository->getTimelineForSection($loadedSection->id);
        $activeRoster = $this->enrollmentRepository->getActiveRosterForSection($loadedSection->id);
        $studentIds = $activeRoster->pluck('student_id')->map(static fn (mixed $id): int => (int) $id)->all();

        return [
            'section' => $loadedSection,
            'sessions' => $sessions,
            'activeRoster' => $activeRoster,
            'studentSummaries' => $this->calculationService->summarizeStudentsInSection($loadedSection->id, $studentIds),
        ];
    }

    /**
     * Retrieve chronological session timeline for an Administrator section view.
     *
     * @return Collection<int, ClassSession>
     */
    public function getTimelineForSection(int $sectionId): Collection
    {
        return $this->classSessionRepository->getTimelineForSection($sectionId);
    }

    public function loadSessionContext(ClassSession $session): ClassSession
    {
        return $this->classSessionRepository->loadContext($session);
    }

    /**
     * Compute clean default scheduling slot values bounded to the section's semester window.
     *
     * @return array{session_date: string, start_time: string, end_time: string, min_date: string, max_date: string}
     */
    public function getDefaultSlotForSection(Section $section): array
    {
        $section->loadMissing('semester');
        $minDate = $section->semester->start_date->toDateString();
        $maxDate = $section->semester->end_date->toDateString();
        $today = now()->toDateString();

        $defaultDate = match (true) {
            $today < $minDate => $minDate,
            $today > $maxDate => $maxDate,
            default => $today,
        };

        $hour = max(8, min(17, (int) now()->format('H')));
        $startTime = sprintf('%02d:00', $hour);
        $endTime = sprintf('%02d:30', min(22, $hour + 1));

        return [
            'session_date' => $defaultDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'min_date' => $minDate,
            'max_date' => $maxDate,
        ];
    }

    /**
     * Schedule a new class session for a section inside a DB transaction.
     *
     * @param array<string, mixed> $validated
     */
    public function create(Section $section, array $validated, User $actor): ClassSession
    {
        return DB::transaction(function () use ($section, $validated, $actor): ClassSession {
            $section->loadMissing('semester');

            $sessionDate = (string) $validated['session_date'];
            $startTime = $this->normalizeTime((string) $validated['start_time']);
            $endTime = $this->normalizeTime((string) $validated['end_time']);

            $this->assertWithinSemester($section, $sessionDate);
            $this->assertValidTimeRange($startTime, $endTime);

            if ($this->classSessionRepository->existsSlotCollision($section->id, $sessionDate, $startTime)) {
                throw new InvalidDomainTransitionException(
                    sprintf('A class session for section %s already exists on %s at %s.', $section->name, $sessionDate, substr($startTime, 0, 5)),
                );
            }

            return $this->classSessionRepository->create([
                'section_id' => $section->id,
                'created_by' => $actor->id,
                'session_date' => $sessionDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'topic' => $validated['topic'] ?? null,
                'marked_at' => null,
                'is_locked' => false,
            ]);
        });
    }

    /**
     * Update session date, time slot, or topic metadata.
     *
     * @param array<string, mixed> $validated
     */
    public function update(ClassSession $session, array $validated, User $actor): ClassSession
    {
        return DB::transaction(function () use ($session, $validated, $actor): ClassSession {
            if (! $actor->isAdmin()) {
                if ($session->is_locked) {
                    throw AttendanceEditWindowExpiredException::sessionLocked($session->id);
                }

                if (! $session->isWithinEditWindow()) {
                    $windowHours = (int) config('unitrack.teacher_edit_window_hours', 24);
                    throw AttendanceEditWindowExpiredException::forSession($session->id, $windowHours);
                }
            }

            $session->loadMissing('section.semester');

            $sessionDate = (string) $validated['session_date'];
            $startTime = $this->normalizeTime((string) $validated['start_time']);
            $endTime = $this->normalizeTime((string) $validated['end_time']);

            $this->assertWithinSemester($session->section, $sessionDate);
            $this->assertValidTimeRange($startTime, $endTime);

            if ($this->classSessionRepository->existsSlotCollision($session->section_id, $sessionDate, $startTime, $session->id)) {
                throw new InvalidDomainTransitionException(
                    sprintf('Another class session for section %s already exists on %s at %s.', $session->section->name, $sessionDate, substr($startTime, 0, 5)),
                );
            }

            return $this->classSessionRepository->update($session, [
                'session_date' => $sessionDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'topic' => $validated['topic'] ?? null,
            ]);
        });
    }

    /**
     * Delete an unmarked session cleanly while protecting sessions that already own audit history.
     */
    public function delete(ClassSession $session, User $actor): void
    {
        if (! $actor->isAdmin() && $session->is_locked) {
            throw AttendanceEditWindowExpiredException::sessionLocked($session->id);
        }

        if ($session->marked_at !== null || $this->classSessionRepository->hasAttendances($session)) {
            throw new InvalidDomainTransitionException(
                'Cannot delete a class session once attendance and audit logs have been recorded.',
            );
        }

        DB::transaction(function () use ($session): void {
            $this->classSessionRepository->delete($session);
        });
    }

    /**
     * Toggle an Administrator manual lock on a session.
     */
    public function toggleLock(ClassSession $session): ClassSession
    {
        return DB::transaction(function () use ($session): ClassSession {
            return $this->classSessionRepository->setLockState($session, ! $session->is_locked);
        });
    }

    private function normalizeTime(string $time): string
    {
        $trimmed = trim($time);

        return strlen($trimmed) === 5 ? $trimmed . ':00' : $trimmed;
    }

    private function assertWithinSemester(Section $section, string $sessionDate): void
    {
        $minDate = $section->semester->start_date->toDateString();
        $maxDate = $section->semester->end_date->toDateString();

        if ($sessionDate < $minDate || $sessionDate > $maxDate) {
            throw new InvalidDomainTransitionException(
                sprintf(
                    'Session date (%s) must fall within the %s semester window (%s to %s).',
                    $sessionDate,
                    $section->semester->name,
                    $minDate,
                    $maxDate,
                ),
            );
        }
    }

    private function assertValidTimeRange(string $startTime, string $endTime): void
    {
        if ($endTime <= $startTime) {
            throw new InvalidDomainTransitionException('Session end time must be strictly after start time.');
        }
    }
}
