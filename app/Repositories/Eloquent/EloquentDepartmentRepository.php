<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Department;
use App\Repositories\Contracts\DepartmentRepositoryInterface;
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
}
