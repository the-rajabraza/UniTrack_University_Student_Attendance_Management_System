<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Section;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Persistence contract for semester course sections.
 */
interface SectionRepositoryInterface
{
    /**
     * Paginate sections with course, department, semester, teacher, and active enrollment count.
     *
     * @param  array{search?: string|null, semester_id?: int|null, department_id?: int|null, teacher_id?: int|null, status?: string|null} $filters
     * @return LengthAwarePaginator<int, Section>
     */
    public function paginateFiltered(array $filters = [], ?int $perPage = null): LengthAwarePaginator;

    /**
     * Retrieve active sections assigned to a specific teacher with roster and session counts.
     *
     * @return Collection<int, Section>
     */
    public function getAssignedToTeacher(int $teacherId, ?int $semesterId = null): Collection;

    /**
     * Retrieve all sections with course and semester loaded for filter dropdowns.
     *
     * @return Collection<int, Section>
     */
    public function getAllWithCourse(?int $semesterId = null): Collection;

    /**
     * Eager-load detail view relations and active enrollment counts on a Section model.
     */
    public function loadDetailRelations(Section $section): Section;

    /**
     * Check whether `(course_id, semester_id, name)` already exists.
     */
    public function existsDuplicate(int $courseId, int $semesterId, string $name, ?int $ignoreSectionId = null): bool;

    /**
     * @param array<string, mixed> $attributes
     */
    public function create(array $attributes): Section;

    /**
     * @param array<string, mixed> $attributes
     */
    public function update(Section $section, array $attributes): Section;

    public function delete(Section $section): void;

    /**
     * Check whether enrollments, class sessions, or leave requests reference this section.
     */
    public function hasDependentRecords(Section $section): bool;

    public function countActive(?int $semesterId = null): int;
}
