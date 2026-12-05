<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Department;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Persistence contract for academic departments.
 */
interface DepartmentRepositoryInterface
{
    /**
     * Retrieve all active departments ordered by name for dropdown selectors.
     *
     * @return Collection<int, Department>
     */
    public function getActiveList(): Collection;

    /**
     * Paginate departments with eager-loaded `courses_count` and `users_count`.
     *
     * @param  array{search?: string|null, status?: string|null} $filters
     * @return LengthAwarePaginator<int, Department>
     */
    public function paginateWithCounts(array $filters = [], ?int $perPage = null): LengthAwarePaginator;

    /**
     * @param array<string, mixed> $attributes
     */
    public function create(array $attributes): Department;

    /**
     * @param array<string, mixed> $attributes
     */
    public function update(Department $department, array $attributes): Department;

    public function delete(Department $department): void;

    /**
     * Determine whether any courses or users still reference this department.
     */
    public function hasDependentRecords(Department $department): bool;
}
