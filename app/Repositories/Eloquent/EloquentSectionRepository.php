<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Section;
use App\Repositories\Contracts\SectionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Eloquent implementation of `SectionRepositoryInterface`.
 *
 * @extends BaseRepository<Section>
 */
final class EloquentSectionRepository extends BaseRepository implements SectionRepositoryInterface
{
    protected function query(): Builder
    {
        return Section::query();
    }

    public function getAssignedToTeacher(int $teacherId, ?int $semesterId = null): Collection
    {
        $query = $this->query()
            ->with(['course.department', 'semester'])
            ->withCount([
                'activeEnrollments',
                'classSessions',
                'classSessions as marked_sessions_count' => static fn (Builder $q) => $q->whereNotNull('marked_at'),
            ])
            ->where('teacher_id', $teacherId)
            ->where('is_active', true);

        if ($semesterId !== null) {
            $query->where('semester_id', $semesterId);
        }

        return $query->orderBy('name')->get();
    }

    public function getAllWithCourse(?int $semesterId = null): Collection
    {
        $query = $this->query()->with(['course', 'semester']);

        if ($semesterId !== null) {
            $query->where('semester_id', $semesterId);
        }

        return $query->orderByDesc('is_active')->orderBy('name')->get();
    }

    public function paginateFiltered(array $filters = [], ?int $perPage = null): LengthAwarePaginator
    {
        $query = $this->query()
            ->with(['course.department', 'semester', 'teacher'])
            ->withCount('activeEnrollments');

        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(static function (Builder $builder) use ($like): void {
                $builder->where('name', 'like', $like)
                    ->orWhere('room', 'like', $like)
                    ->orWhereHas('course', static function (Builder $courseQuery) use ($like): void {
                        $courseQuery->where('code', 'like', $like)
                            ->orWhere('title', 'like', $like);
                    });
            });
        }

        if (! empty($filters['semester_id'])) {
            $query->where('semester_id', (int) $filters['semester_id']);
        }

        if (! empty($filters['department_id'])) {
            $departmentId = (int) $filters['department_id'];
            $query->whereHas('course', static function (Builder $courseQuery) use ($departmentId): void {
                $courseQuery->where('department_id', $departmentId);
            });
        }

        if (! empty($filters['teacher_id'])) {
            $query->where('teacher_id', (int) $filters['teacher_id']);
        }

        $status = $filters['status'] ?? null;
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $query->orderByDesc('is_active')->orderBy('name');

        return $this->paginateQuery($query, $perPage);
    }

    public function loadDetailRelations(Section $section): Section
    {
        return $section
            ->loadMissing(['course.department', 'semester', 'teacher'])
            ->loadCount('activeEnrollments');
    }

    public function existsDuplicate(int $courseId, int $semesterId, string $name, ?int $ignoreSectionId = null): bool
    {
        $query = $this->query()
            ->where('course_id', $courseId)
            ->where('semester_id', $semesterId)
            ->where('name', $name);

        if ($ignoreSectionId !== null) {
            $query->where('id', '!=', $ignoreSectionId);
        }

        return $query->exists();
    }

    public function create(array $attributes): Section
    {
        /** @var Section $section */
        $section = $this->query()->create($attributes);

        return $this->loadDetailRelations($section);
    }

    public function update(Section $section, array $attributes): Section
    {
        $section->fill($attributes);
        $section->save();

        return $this->loadDetailRelations($section);
    }

    public function delete(Section $section): void
    {
        $section->delete();
    }

    public function hasDependentRecords(Section $section): bool
    {
        return $section->enrollments()->exists()
            || $section->classSessions()->exists()
            || $section->leaveRequests()->exists();
    }

    public function countActive(?int $semesterId = null): int
    {
        $query = $this->query()->where('is_active', true);

        if ($semesterId !== null) {
            $query->where('semester_id', $semesterId);
        }

        return $query->count();
    }
}
