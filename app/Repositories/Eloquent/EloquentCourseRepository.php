<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Course;
use App\Repositories\Contracts\CourseRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Eloquent implementation of `CourseRepositoryInterface`.
 *
 * @extends BaseRepository<Course>
 */
final class EloquentCourseRepository extends BaseRepository implements CourseRepositoryInterface
{
    protected function query(): Builder
    {
        return Course::query();
    }

    public function getActiveList(): Collection
    {
        return $this->query()
            ->with('department')
            ->active()
            ->orderBy('code')
            ->get();
    }

    public function paginateFiltered(array $filters = [], ?int $perPage = null): LengthAwarePaginator
    {
        $query = $this->query()
            ->with('department')
            ->withCount('sections');

        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(static function (Builder $builder) use ($like): void {
                $builder->where('code', 'like', $like)
                    ->orWhere('title', 'like', $like);
            });
        }

        if (! empty($filters['department_id'])) {
            $query->where('department_id', (int) $filters['department_id']);
        }

        $status = $filters['status'] ?? null;
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $query->orderBy('code');

        return $this->paginateQuery($query, $perPage);
    }

    public function create(array $attributes): Course
    {
        /** @var Course $course */
        $course = $this->query()->create($attributes);

        return $course->loadMissing('department');
    }

    public function update(Course $course, array $attributes): Course
    {
        $course->fill($attributes);
        $course->save();

        return $course->loadMissing('department');
    }

    public function delete(Course $course): void
    {
        $course->delete();
    }

    public function hasSections(Course $course): bool
    {
        return $course->sections()->exists();
    }

    public function countActive(): int
    {
        return $this->query()->active()->count();
    }
}
