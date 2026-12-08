<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Course;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Persistence contract for the university course catalog.
 */
interface CourseRepositoryInterface
{
    /**
     * Retrieve all active courses with department loaded for section forms.
     *
     * @return Collection<int, Course>
     */
    public function getActiveList(): Collection;

    /**
     * Paginate courses with department relation and `sections_count`.
     *
     * @param  array{search?: string|null, department_id?: int|null, status?: string|null} $filters
     * @return LengthAwarePaginator<int, Course>
     */
    public function paginateFiltered(array $filters = [], ?int $perPage = null): LengthAwarePaginator;

    /**
     * @param array<string, mixed> $attributes
     */
    public function create(array $attributes): Course;

    /**
     * @param array<string, mixed> $attributes
     */
    public function update(Course $course, array $attributes): Course;

    public function delete(Course $course): void;

    public function hasSections(Course $course): bool;

    public function countActive(): int;
}
