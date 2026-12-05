<?php

declare(strict_types=1);

namespace App\Services\Academic;

use App\Exceptions\InvalidDomainTransitionException;
use App\Models\Course;
use App\Models\Department;
use App\Repositories\Contracts\CourseRepositoryInterface;
use App\Repositories\Contracts\DepartmentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Orchestrates university Course catalog CRUD and department lookups.
 */
final readonly class CourseService
{
    public function __construct(
        private CourseRepositoryInterface $courseRepository,
        private DepartmentRepositoryInterface $departmentRepository,
    ) {}

    /**
     * @param  array{search?: string|null, department_id?: int|null, status?: string|null} $filters
     * @return LengthAwarePaginator<int, Course>
     */
    public function list(array $filters = []): LengthAwarePaginator
    {
        return $this->courseRepository->paginateFiltered($filters);
    }

    /**
     * @return Collection<int, Department>
     */
    public function getActiveDepartments(): Collection
    {
        return $this->departmentRepository->getActiveList();
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function create(array $validated): Course
    {
        return DB::transaction(fn (): Course => $this->courseRepository->create([
            'department_id' => (int) $validated['department_id'],
            'code' => (string) $validated['code'],
            'title' => (string) $validated['title'],
            'credit_hours' => (int) $validated['credit_hours'],
            'description' => $validated['description'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]));
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function update(Course $course, array $validated): Course
    {
        return DB::transaction(fn (): Course => $this->courseRepository->update($course, [
            'department_id' => (int) $validated['department_id'],
            'code' => (string) $validated['code'],
            'title' => (string) $validated['title'],
            'credit_hours' => (int) $validated['credit_hours'],
            'description' => $validated['description'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]));
    }

    /**
     * Delete a course only when no sections instantiate it.
     */
    public function delete(Course $course): void
    {
        if ($this->courseRepository->hasSections($course)) {
            throw new InvalidDomainTransitionException(
                sprintf(
                    'Cannot delete course %s because sections exist for it. Deactivate the course instead.',
                    $course->code,
                ),
            );
        }

        DB::transaction(function () use ($course): void {
            $this->courseRepository->delete($course);
        });
    }
}
