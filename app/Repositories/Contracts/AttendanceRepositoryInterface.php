<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Attendance;
use App\Models\ClassSession;
use Illuminate\Database\Eloquent\Collection;

/**
 * Persistence contract for student attendance records (`attendances`) and SQL-aggregated summaries.
 */
interface AttendanceRepositoryInterface
{
    /**
     * Retrieve all attendance rows for a class session keyed by `student_id`.
     *
     * @return Collection<int, Attendance>
     */
    public function getKeyedByStudentForSession(int $classSessionId): Collection;

    /**
     * Locate a single attendance row for a specific session and student if present.
     */
    public function findBySessionAndStudent(int $classSessionId, int $studentId): ?Attendance;

    /**
     * Create a single attendance record.
     *
     * @param array<string, mixed> $attributes
     */
    public function create(array $attributes): Attendance;

    /**
     * Update an existing attendance record.
     *
     * @param array<string, mixed> $attributes
     */
    public function update(Attendance $attendance, array $attributes): Attendance;

    /**
     * Compute SQL-aggregated status counts for one student in one section across marked sessions.
     *
     * @return array{total: int, present: int, late: int, leave: int, absent: int}
     */
    public function getStudentSectionCounts(int $studentId, int $sectionId): array;

    /**
     * Compute SQL-aggregated status counts for a student grouped by `section_id` (zero N+1).
     *
     * @param  list<int>                                                                       $sectionIds
     * @return array<int, array{total: int, present: int, late: int, leave: int, absent: int}>
     */
    public function getGroupedCountsForStudent(int $studentId, array $sectionIds): array;

    /**
     * Compute SQL-aggregated status counts for all students in a section grouped by `student_id` (zero N+1).
     *
     * @return array<int, array{total: int, present: int, late: int, leave: int, absent: int}>
     */
    public function getGroupedCountsForSection(int $sectionId): array;

    /**
     * Retrieve reverse-chronological conducted sessions for a section with a single student's attendance eager-loaded.
     *
     * @return Collection<int, ClassSession>
     */
    public function getStudentHistoryForSection(int $studentId, int $sectionId): Collection;
}
