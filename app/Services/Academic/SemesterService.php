<?php

declare(strict_types=1);

namespace App\Services\Academic;

use App\Enums\SemesterStatus;
use App\Exceptions\InvalidDomainTransitionException;
use App\Models\Semester;
use App\Repositories\Contracts\SemesterRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Orchestrates academic Semester CRUD and guarantees atomic single-current-semester state.
 */
final readonly class SemesterService
{
    public function __construct(
        private SemesterRepositoryInterface $semesterRepository,
    ) {}

    /**
     * @param  array{status?: string|null}         $filters
     * @return LengthAwarePaginator<int, Semester>
     */
    public function list(array $filters = []): LengthAwarePaginator
    {
        return $this->semesterRepository->paginateWithCounts($filters);
    }

    /**
     * Create a semester; if `is_current` is true, atomically clear `is_current` on all others.
     *
     * @param array<string, mixed> $validated
     */
    public function create(array $validated): Semester
    {
        return DB::transaction(function () use ($validated): Semester {
            $isCurrent = (bool) ($validated['is_current'] ?? false);

            if ($isCurrent) {
                $this->semesterRepository->clearCurrentFlag();
            }

            return $this->semesterRepository->create([
                'code' => (string) $validated['code'],
                'name' => (string) $validated['name'],
                'start_date' => (string) $validated['start_date'],
                'end_date' => (string) $validated['end_date'],
                'status' => SemesterStatus::from((string) $validated['status']),
                'is_current' => $isCurrent,
            ]);
        });
    }

    /**
     * Update a semester; atomically unset `is_current` on other semesters when promoted.
     *
     * @param array<string, mixed> $validated
     */
    public function update(Semester $semester, array $validated): Semester
    {
        return DB::transaction(function () use ($semester, $validated): Semester {
            $isCurrent = (bool) ($validated['is_current'] ?? false);

            if ($isCurrent) {
                $this->semesterRepository->clearCurrentFlag($semester->id);
            }

            return $this->semesterRepository->update($semester, [
                'code' => (string) $validated['code'],
                'name' => (string) $validated['name'],
                'start_date' => (string) $validated['start_date'],
                'end_date' => (string) $validated['end_date'],
                'status' => SemesterStatus::from((string) $validated['status']),
                'is_current' => $isCurrent,
            ]);
        });
    }

    /**
     * Delete a semester only when it has no scheduled sections.
     */
    public function delete(Semester $semester): void
    {
        if ($this->semesterRepository->hasSections($semester)) {
            throw new InvalidDomainTransitionException(
                sprintf(
                    'Cannot delete semester %s because course sections are scheduled in it. Archive the semester instead.',
                    $semester->name,
                ),
            );
        }

        DB::transaction(function () use ($semester): void {
            $this->semesterRepository->delete($semester);
        });
    }
}
