<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\SemesterStatus;
use App\Models\Semester;
use App\Repositories\Contracts\SemesterRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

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

    public function getAllOrdered(): Collection
    {
        return $this->query()
            ->orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->get();
    }

    public function paginateWithCounts(array $filters = [], ?int $perPage = null): LengthAwarePaginator
    {
        $query = $this->query()->withCount('sections');

        $status = isset($filters['status']) ? trim((string) $filters['status']) : '';
        if ($status !== '' && SemesterStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        $query->orderByDesc('is_current')->orderByDesc('start_date');

        return $this->paginateQuery($query, $perPage);
    }

    public function create(array $attributes): Semester
    {
        /** @var Semester $semester */
        $semester = $this->query()->create($attributes);

        return $semester;
    }

    public function update(Semester $semester, array $attributes): Semester
    {
        $semester->fill($attributes);
        $semester->save();

        return $semester;
    }

    public function clearCurrentFlag(?int $exceptSemesterId = null): void
    {
        $query = $this->query()->where('is_current', true);

        if ($exceptSemesterId !== null) {
            $query->where('id', '!=', $exceptSemesterId);
        }

        $query->update(['is_current' => false]);
    }

    public function delete(Semester $semester): void
    {
        $semester->delete();
    }

    public function hasSections(Semester $semester): bool
    {
        return $semester->sections()->exists();
    }
}
