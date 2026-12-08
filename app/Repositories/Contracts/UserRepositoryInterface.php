<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Persistence contract for UniTrack user accounts across authentication,
 * administration, teacher assignment, and student enrollment workflows.
 */
interface UserRepositoryInterface
{
    /**
     * Locate a user by Roll Number (`CSC-24S-050`), Employee ID (`FAC-1001`),
     * or optional lowercase Email address.
     */
    public function findByLoginIdentifier(string $identifier): ?User;

    /**
     * Paginate users with optional search, role, department, and active filters.
     *
     * @param  array{search?: string|null, role?: string|null, department_id?: int|null, status?: string|null} $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginateFiltered(array $filters = [], ?int $perPage = null): LengthAwarePaginator;

    /**
     * Persist a newly created user account from server-validated attributes.
     *
     * @param array<string, mixed> $attributes
     */
    public function create(array $attributes): User;

    /**
     * Update an existing user record (Admin user management).
     *
     * @param array<string, mixed> $attributes
     */
    public function update(User $user, array $attributes): User;

    /**
     * Update allowed profile fields for an authenticated user.
     *
     * @param array<string, mixed> $attributes
     */
    public function updateProfile(User $user, array $attributes): User;

    /**
     * Record the user's most recent successful login timestamp.
     */
    public function recordLastLogin(User $user): void;

    /**
     * Retrieve all active Teachers ordered by name for section assignment dropdowns.
     *
     * @return Collection<int, User>
     */
    public function getActiveTeachers(): Collection;

    /**
     * Find a specific active Teacher by ID (or null if missing/inactive/non-teacher).
     */
    public function findActiveTeacherById(int $id): ?User;

    /**
     * Retrieve active Students not yet enrolled in the given section for bulk enrollment UI.
     *
     * @return Collection<int, User>
     */
    public function getActiveStudentsNotEnrolledIn(int $sectionId, ?string $search = null): Collection;

    /**
     * Retrieve active Students matching the provided IDs.
     *
     * @param  list<int>             $studentIds
     * @return Collection<int, User>
     */
    public function findActiveStudentsByIds(array $studentIds): Collection;

    /**
     * Determine whether a user owns historical academic records bound to their current role.
     */
    public function hasRoleBoundRecords(User $user): bool;

    /**
     * Count active users grouped by role slug (`students`, `teachers`, `admins`).
     *
     * @return array{students: int, teachers: int, admins: int}
     */
    public function countActiveByRole(): array;
}
