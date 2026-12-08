<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\LeaveRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Persistence contract for Student leave submissions and Teacher/Admin review queues.
 */
interface LeaveRequestRepositoryInterface
{
    /**
     * Find a leave request with student, section, course, semester, teacher, and reviewer loaded.
     */
    public function findWithContext(int $leaveRequestId): ?LeaveRequest;

    /**
     * Acquire a pessimistic row lock (`SELECT ... FOR UPDATE`) inside an active transaction
     * to prevent concurrent double-approval or double-cancellation race conditions.
     */
    public function findForUpdate(int $leaveRequestId): ?LeaveRequest;

    /**
     * Paginate leave requests submitted by a specific Student.
     *
     * @return LengthAwarePaginator<int, LeaveRequest>
     */
    public function paginateForStudent(int $studentId, ?string $status = null, ?int $perPage = null): LengthAwarePaginator;

    /**
     * Paginate leave requests strictly scoped to sections taught by a given Teacher.
     *
     * @param  array{status?: string|null, section_id?: int|null, search?: string|null} $filters
     * @return LengthAwarePaginator<int, LeaveRequest>
     */
    public function paginateForTeacher(int $teacherId, array $filters = [], ?int $perPage = null): LengthAwarePaginator;

    /**
     * Paginate leave requests across all sections for an Administrator.
     *
     * @param  array{status?: string|null, section_id?: int|null, search?: string|null} $filters
     * @return LengthAwarePaginator<int, LeaveRequest>
     */
    public function paginateForAdmin(array $filters = [], ?int $perPage = null): LengthAwarePaginator;

    /**
     * Count leave requests grouped by queue tab (`pending`, `approved`, `rejected`) for a Teacher.
     *
     * @return array{pending: int, approved: int, rejected: int}
     */
    public function countTabsForTeacher(int $teacherId): array;

    /**
     * Count leave requests grouped by queue tab (`pending`, `approved`, `rejected`) globally.
     *
     * @return array{pending: int, approved: int, rejected: int}
     */
    public function countTabsForAdmin(): array;

    /**
     * Count leave requests grouped by status (`pending`, `approved`, `rejected`) for a Student.
     *
     * @return array{pending: int, approved: int, rejected: int}
     */
    public function countByStatusForStudent(int $studentId): array;

    /**
     * Determine whether the student already has a `pending` or `approved` leave request
     * for `$sectionId` whose date range overlaps `[$fromDate, $toDate]`.
     */
    public function hasOverlappingActiveLeave(
        int $studentId,
        int $sectionId,
        string $fromDate,
        string $toDate,
        ?int $ignoreLeaveId = null,
    ): bool;

    /**
     * @param array<string, mixed> $attributes
     */
    public function create(array $attributes): LeaveRequest;

    /**
     * @param array<string, mixed> $attributes
     */
    public function update(LeaveRequest $leaveRequest, array $attributes): LeaveRequest;
}
