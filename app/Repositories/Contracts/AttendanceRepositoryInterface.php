<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\Report\ReportFilterData;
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

    /**
     * Retrieve a student's most recent marked attendance entries with course and section loaded.
     *
     * @return Collection<int, Attendance>
     */
    public function getRecentForStudent(int $studentId, int $limit = 8): Collection;

    /**
     * Aggregate university-wide attendance counts, department comparisons, 30-day trends,
     * and per-enrollment status totals via grouped SQL queries (zero N+1).
     *
     * @return array{
     *     status_counts: array{total: int, present: int, late: int, leave: int, absent: int},
     *     department_rows: list<array{department_id: int, code: string, name: string, total: int, present: int, late: int, leave: int, absent: int}>,
     *     trend_rows: list<array{date: string, total: int, present: int, late: int, leave: int, absent: int}>,
     *     enrollment_rows: list<array{section_id: int, course_code: string, section_name: string, teacher_name: string|null, student_id: int, total: int, present: int, late: int, leave: int, absent: int}>
     * }
     */
    public function getUniversityAnalytics(?int $semesterId = null, int $trendDays = 30): array;

    /**
     * Aggregate teacher-scoped status totals, section comparisons, and active student counts.
     *
     * @return array{
     *     status_counts: array{total: int, present: int, late: int, leave: int, absent: int},
     *     section_rows: list<array{section_id: int, course_code: string, section_name: string, total: int, present: int, late: int, leave: int, absent: int}>,
     *     enrollment_rows: list<array{section_id: int, course_code: string, section_name: string, student_id: int, student_name: string, roll_number: string, total: int, present: int, late: int, leave: int, absent: int}>
     * }
     */
    public function getTeacherAnalytics(int $teacherId, ?int $semesterId = null): array;

    /**
     * Query SQL-aggregated attendance summary rows matching multi-criteria report filters
     * and mandatory role scoping (`$forcedTeacherId` or `$forcedStudentId`).
     *
     * @return list<array{
     *     enrollment_id: int,
     *     student_id: int,
     *     student_name: string,
     *     roll_number: string,
     *     student_email: string|null,
     *     department_id: int,
     *     department_code: string,
     *     department_name: string,
     *     semester_id: int,
     *     semester_name: string,
     *     course_id: int,
     *     course_code: string,
     *     course_title: string,
     *     section_id: int,
     *     section_name: string,
     *     teacher_name: string|null,
     *     total: int,
     *     present: int,
     *     late: int,
     *     leave: int,
     *     absent: int
     * }>
     */
    public function getFilteredSummaryRows(
        ReportFilterData $filter,
        ?int $forcedTeacherId = null,
        ?int $forcedStudentId = null,
    ): array;
}
