<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Repositories\Contracts\EnrollmentRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Eloquent implementation of `EnrollmentRepositoryInterface`.
 *
 * @extends BaseRepository<Enrollment>
 */
final class EloquentEnrollmentRepository extends BaseRepository implements EnrollmentRepositoryInterface
{
    protected function query(): Builder
    {
        return Enrollment::query();
    }

    public function getRosterForSection(int $sectionId): Collection
    {
        return $this->query()
            ->with(['student.department'])
            ->where('section_id', $sectionId)
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 WHEN status = 'completed' THEN 1 ELSE 2 END")
            ->orderBy('enrolled_at')
            ->get();
    }

    public function getActiveRosterForSection(int $sectionId): Collection
    {
        return $this->query()
            ->select('enrollments.*')
            ->join('users', 'enrollments.student_id', '=', 'users.id')
            ->with(['student.department'])
            ->where('enrollments.section_id', $sectionId)
            ->where('enrollments.status', EnrollmentStatus::Active)
            ->orderBy('users.name')
            ->orderBy('users.roll_number')
            ->get();
    }

    public function getActiveStudentIdsForSection(int $sectionId): array
    {
        return $this->query()
            ->where('section_id', $sectionId)
            ->active()
            ->pluck('student_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    public function getActiveForStudent(int $studentId, ?int $semesterId = null): Collection
    {
        $query = $this->query()
            ->with(['section.course.department', 'section.semester', 'section.teacher'])
            ->where('student_id', $studentId)
            ->where('status', EnrollmentStatus::Active);

        if ($semesterId !== null) {
            $query->whereHas('section', static function (Builder $sectionQuery) use ($semesterId): void {
                $sectionQuery->where('semester_id', $semesterId);
            });
        }

        return $query->orderByDesc('enrolled_at')->get();
    }

    public function countActiveForSection(int $sectionId): int
    {
        return $this->query()
            ->where('section_id', $sectionId)
            ->active()
            ->count();
    }

    public function findBySectionAndStudent(int $sectionId, int $studentId): ?Enrollment
    {
        return $this->query()
            ->where('section_id', $sectionId)
            ->where('student_id', $studentId)
            ->first();
    }

    public function getExistingStudentIdsForSection(int $sectionId, array $studentIds): array
    {
        if ($studentIds === []) {
            return [];
        }

        return $this->query()
            ->where('section_id', $sectionId)
            ->whereIn('student_id', $studentIds)
            ->pluck('student_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    public function create(array $attributes): Enrollment
    {
        /** @var Enrollment $enrollment */
        $enrollment = $this->query()->create($attributes);

        return $enrollment->loadMissing('student');
    }

    public function bulkInsert(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $this->query()->insert($rows);
    }

    public function updateStatus(Enrollment $enrollment, EnrollmentStatus $status): Enrollment
    {
        $enrollment->status = $status;
        $enrollment->save();

        return $enrollment;
    }

    public function getActiveBySectionAndStudents(int $sectionId, array $studentIds): Collection
    {
        if ($studentIds === []) {
            return new Collection;
        }

        return $this->query()
            ->with(['student'])
            ->where('section_id', $sectionId)
            ->whereIn('student_id', $studentIds)
            ->active()
            ->get();
    }

    public function updateShortageNotifiedAt(Enrollment $enrollment, ?CarbonInterface $notifiedAt): Enrollment
    {
        $enrollment->last_shortage_notified_at = $notifiedAt;
        $enrollment->save();

        return $enrollment;
    }
}
