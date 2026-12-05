<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared Eloquent repository foundation enforcing bounded pagination,
 * eager-loading helpers, and allowlisted sorting across domain repositories.
 *
 * @template TModel of Model
 */
abstract class BaseRepository
{
    /**
     * Resolve a fresh query builder instance for the managed Eloquent model.
     *
     * @return Builder<TModel>
     */
    abstract protected function query(): Builder;

    /**
     * Find a record by primary key with optional eager-loaded relationships.
     *
     * @param  int               $id        Primary key identifier.
     * @param  array<int,string> $relations Eager-load relation names.
     * @return TModel|null
     */
    public function findById(int $id, array $relations = []): ?Model
    {
        return $this->query()->with($relations)->find($id);
    }

    /**
     * Find a record by primary key or throw ModelNotFoundException.
     *
     * @param  int               $id        Primary key identifier.
     * @param  array<int,string> $relations Eager-load relation names.
     * @return TModel
     */
    public function findOrFail(int $id, array $relations = []): Model
    {
        return $this->query()->with($relations)->findOrFail($id);
    }

    /**
     * Paginate a builder while clamping page size within configured safety bounds.
     *
     * @param  Builder<TModel>                   $query   Prepared Eloquent query builder.
     * @param  int|null                          $perPage Requested items per page.
     * @return LengthAwarePaginator<int, TModel>
     */
    protected function paginateQuery(Builder $query, ?int $perPage = null): LengthAwarePaginator
    {
        $defaultPerPage = (int) config('unitrack.pagination.default_per_page', 15);
        $maxPerPage = (int) config('unitrack.pagination.max_per_page', 100);

        $resolvedPerPage = $perPage ?? $defaultPerPage;
        $boundedPerPage = max(1, min($resolvedPerPage, $maxPerPage));

        return $query->paginate($boundedPerPage)->withQueryString();
    }

    /**
     * Validate a requested sort column against an explicit repository allowlist.
     *
     * Prevents SQL ORDER BY injection when sorting tables from query parameters.
     *
     * @param string|null       $column         Client-requested sort column.
     * @param array<int,string> $allowedColumns Permitted database columns.
     * @param string            $default        Fallback column when invalid or omitted.
     */
    protected function resolveSortColumn(?string $column, array $allowedColumns, string $default): string
    {
        if ($column !== null && in_array($column, $allowedColumns, true)) {
            return $column;
        }

        return $default;
    }

    /**
     * Normalize a requested sort direction strictly to 'asc' or 'desc'.
     *
     * @param string|null $direction Client-requested sort direction.
     * @param string      $default   Fallback direction ('asc' or 'desc').
     */
    protected function resolveSortDirection(?string $direction, string $default = 'asc'): string
    {
        $normalized = mb_strtolower(trim((string) $direction));

        if (in_array($normalized, ['asc', 'desc'], true)) {
            return $normalized;
        }

        return $default === 'desc' ? 'desc' : 'asc';
    }
}
