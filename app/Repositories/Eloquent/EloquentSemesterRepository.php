<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Semester;
use App\Repositories\Contracts\SemesterRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Eloquent implementation of `SemesterRepositoryInterface`.
 *
 * @extends BaseRepository<Semester>
 */
final class EloquentSemesterRepository extends BaseRepository implements SemesterRepositoryInterface
{
    protected function query(): Builder
    {
        return Semester::query();
    }

    public function getCurrent(): ?Semester
    {
        return $this->query()
            ->current()
            ->first(['id', 'code', 'name', 'status', 'is_current']);
    }
}
