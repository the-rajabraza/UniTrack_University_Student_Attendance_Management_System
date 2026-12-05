<?php

declare(strict_types=1);

namespace App\Services\Academic;

use App\Exceptions\InvalidDomainTransitionException;
use App\Models\Department;
use App\Repositories\Contracts\DepartmentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Orchestrates academic Department CRUD while protecting referential integrity.
 */
final readonly class DepartmentService
{
    public function __construct(
        private DepartmentRepositoryInterface $departmentRepository,
    ) {}

    /**
     * @param  array{search?: string|null, status?: string|null} $filters
     * @return LengthAwarePaginator<int, Department>
     */
    public function list(array $filters = []): LengthAwarePaginator
    {
        return $this->departmentRepository->paginateWithCounts($filters);
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function create(array $validated): Department
    {
        return DB::transaction(fn (): Department => $this->departmentRepository->create([
            'code' => (string) $validated['code'],
            'name' => (string) $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]));
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function update(Department $department, array $validated): Department
    {
        return DB::transaction(fn (): Department => $this->departmentRepository->update($department, [
            'code' => (string) $validated['code'],
            'name' => (string) $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]));
    }

    /**
     * Delete a department only when no courses or users reference it.
     */
    public function delete(Department $department): void
    {
        if ($this->departmentRepository->hasDependentRecords($department)) {
            throw new InvalidDomainTransitionException(
                sprintf(
                    'Cannot delete department %s because courses or users are still linked to it. Deactivate the department instead.',
                    $department->code,
                ),
            );
        }

        DB::transaction(function () use ($department): void {
            $this->departmentRepository->delete($department);
        });
    }
}
