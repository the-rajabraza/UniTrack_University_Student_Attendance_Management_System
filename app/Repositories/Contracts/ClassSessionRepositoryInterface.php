<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\ClassSession;
use App\Models\LeaveRequest;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Persistence contract for scheduled class sessions (`class_sessions`).
 */
interface ClassSessionRepositoryInterface
{
    /**
     * Find a class session with its section, course, department, semester, teacher, and creator loaded.
     */
    public function findWithContext(int $sessionId): ?ClassSession;

    /**
     * Load section/course/semester/teacher/creator context onto an existing bound ClassSession model.
     */
    public function loadContext(ClassSession $session): ClassSession;

    /**
     * Retrieve all sessions for a section ordered newest-first with attendance status counts.
     *
     * @return Collection<int, ClassSession>
     */
    public function getTimelineForSection(int $sectionId): Collection;

    /**
     * Paginate sessions for a section ordered newest-first with attendance status counts.
     *
     * @return LengthAwarePaginator<int, ClassSession>
     */
    public function paginateForSection(int $sectionId, ?int $perPage = null): LengthAwarePaginator;

    /**
     * Determine whether `(section_id, session_date, start_time)` already exists.
     */
    public function existsSlotCollision(
        int $sectionId,
        string $sessionDate,
        string $startTime,
        ?int $ignoreSessionId = null,
    ): bool;

    /**
     * Check whether any student attendance rows have already been persisted for a session.
     */
    public function hasAttendances(ClassSession $session): bool;

    /**
     * @param array<string, mixed> $attributes
     */
    public function create(array $attributes): ClassSession;

    /**
     * @param array<string, mixed> $attributes
     */
    public function update(ClassSession $session, array $attributes): ClassSession;

    public function delete(ClassSession $session): void;

    /**
     * Anchor the initial `marked_at` timestamp when attendance is recorded for the first time.
     */
    public function setInitialMarkedAt(ClassSession $session, CarbonInterface $markedAt): ClassSession;

    /**
     * Toggle or set an Administrator manual lock on a class session.
     */
    public function setLockState(ClassSession $session, bool $locked): ClassSession;

    /**
     * Retrieve approved leave requests covering `$sessionDate` in `$sectionId`, keyed by `student_id`.
     *
     * @return Collection<int, LeaveRequest>
     */
    public function getApprovedLeavesForSessionDate(int $sectionId, string $sessionDate): Collection;

    /**
     * Retrieve all class sessions in `$sectionId` whose `session_date` falls within `[$fromDate, $toDate]`.
     *
     * @return Collection<int, ClassSession>
     */
    public function getSessionsInDateRange(int $sectionId, string $fromDate, string $toDate): Collection;

    /**
     * Retrieve the most recent class sessions across sections assigned to a Teacher.
     *
     * @return Collection<int, ClassSession>
     */
    public function getRecentForTeacher(int $teacherId, ?int $semesterId = null, int $limit = 6): Collection;
}
