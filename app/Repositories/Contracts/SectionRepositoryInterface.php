<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Section;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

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
}
