<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Semester;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Persistence contract for academic semesters.
 */
interface SemesterRepositoryInterface
{
    /**
     * Resolve the designated current academic semester (or null if none marked current).
     */
    public function getCurrent(): ?Semester;

    /**
     * Retrieve all semesters ordered newest first for filter and section forms.
     *
     * @return Collection<int, Semester>
     */
    public function getAllOrdered(): Collection;

    /**
     * Paginate semesters with eager `sections_count`.
     *
     * @param  array{status?: string|null}         $filters
     * @return LengthAwarePaginator<int, Semester>
     */
    public function paginateWithCounts(array $filters = [], ?int $perPage = null): LengthAwarePaginator;

    /**
     * @param array<string, mixed> $attributes
     */
    public function create(array $attributes): Semester;

    /**
     * @param array<string, mixed> $attributes
     */
    public function update(Semester $semester, array $attributes): Semester;

    /**
     * Clear `is_current` on all semesters (optionally excluding one ID) inside a transaction.
     */
    public function clearCurrentFlag(?int $exceptSemesterId = null): void;

    public function delete(Semester $semester): void;

    public function hasSections(Semester $semester): bool;
}
