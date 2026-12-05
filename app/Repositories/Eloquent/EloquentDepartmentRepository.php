<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Department;
use App\Repositories\Contracts\DepartmentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Eloquent implementation of `DepartmentRepositoryInterface`.
 *
 * @extends BaseRepository<Department>
 */
final class EloquentDepartmentRepository extends BaseRepository implements DepartmentRepositoryInterface
{
    protected function query(): Builder
    {
        return Department::query();
    }

    public function getActiveList(): Collection
    {
        return $this->query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'code', 'name']);
    }

    public function paginateWithCounts(array $filters = [], ?int $perPage = null): LengthAwarePaginator
    {
        $query = $this->query()->withCount(['courses', 'users']);

        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(static function (Builder $builder) use ($like): void {
                $builder->where('code', 'like', $like)
                    ->orWhere('name', 'like', $like);
            });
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

    public function create(array $attributes): Department
    {
        /** @var Department $department */
        $department = $this->query()->create($attributes);

        return $department;
    }

    public function update(Department $department, array $attributes): Department
    {
        $department->fill($attributes);
        $department->save();

        return $department;
    }

    public function delete(Department $department): void
    {
        $department->delete();
    }

    public function hasDependentRecords(Department $department): bool
    {
        return $department->courses()->exists() || $department->users()->exists();
    }
}
