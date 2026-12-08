<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\LeaveRequestStatus;
use App\Models\LeaveRequest;
use App\Repositories\Contracts\LeaveRequestRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Eloquent implementation of `LeaveRequestRepositoryInterface`.
 *
 * @extends BaseRepository<LeaveRequest>
 */
final class EloquentLeaveRequestRepository extends BaseRepository implements LeaveRequestRepositoryInterface
{
    protected function query(): Builder
    {
        return LeaveRequest::query();
    }

    public function findWithContext(int $leaveRequestId): ?LeaveRequest
    {
        /** @var LeaveRequest|null $leave */
        $leave = $this->query()
            ->with(['student.department', 'section.course', 'section.semester', 'section.teacher', 'reviewer'])
            ->find($leaveRequestId);

        return $leave;
    }

    public function findForUpdate(int $leaveRequestId): ?LeaveRequest
    {
        /** @var LeaveRequest|null $leave */
        $leave = $this->query()
            ->with(['student', 'section.course', 'section.semester', 'section.teacher'])
            ->whereKey($leaveRequestId)
            ->lockForUpdate()
            ->first();

        return $leave;
    }

    public function paginateForStudent(int $studentId, ?string $status = null, ?int $perPage = null): LengthAwarePaginator
    {
        $query = $this->query()
            ->with(['section.course', 'section.semester', 'section.teacher', 'reviewer'])
            ->where('student_id', $studentId);

        if ($status !== null && $status !== '' && LeaveRequestStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        $query->orderByDesc('created_at')->orderByDesc('id');

        return $this->paginateQuery($query, $perPage);
    }

    public function paginateForTeacher(int $teacherId, array $filters = [], ?int $perPage = null): LengthAwarePaginator
    {
        $query = $this->query()
            ->with(['student.department', 'section.course', 'section.semester', 'reviewer'])
            ->forTeacher($teacherId);

        return $this->applyQueueFilters($query, $filters, $perPage);
    }

    public function paginateForAdmin(array $filters = [], ?int $perPage = null): LengthAwarePaginator
    {
        $query = $this->query()
            ->with(['student.department', 'section.course', 'section.semester', 'section.teacher', 'reviewer']);

        return $this->applyQueueFilters($query, $filters, $perPage);
    }

    public function countTabsForTeacher(int $teacherId): array
    {
        $row = DB::table('leave_requests')
            ->join('sections', 'leave_requests.section_id', '=', 'sections.id')
            ->where('sections.teacher_id', $teacherId)
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN leave_requests.status = 'pending' THEN 1 ELSE 0 END), 0) as pending_count,
                COALESCE(SUM(CASE WHEN leave_requests.status = 'approved' THEN 1 ELSE 0 END), 0) as approved_count,
                COALESCE(SUM(CASE WHEN leave_requests.status = 'rejected' THEN 1 ELSE 0 END), 0) as rejected_count",
            )
            ->first();

        return [
            'pending' => (int) ($row->pending_count ?? 0),
            'approved' => (int) ($row->approved_count ?? 0),
            'rejected' => (int) ($row->rejected_count ?? 0),
        ];
    }

    public function countTabsForAdmin(): array
    {
        $row = DB::table('leave_requests')
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) as pending_count,
                COALESCE(SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END), 0) as approved_count,
                COALESCE(SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END), 0) as rejected_count",
            )
            ->first();

        return [
            'pending' => (int) ($row->pending_count ?? 0),
            'approved' => (int) ($row->approved_count ?? 0),
            'rejected' => (int) ($row->rejected_count ?? 0),
        ];
    }

    public function countByStatusForStudent(int $studentId): array
    {
        $row = DB::table('leave_requests')
            ->where('student_id', $studentId)
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) as pending_count,
                COALESCE(SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END), 0) as approved_count,
                COALESCE(SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END), 0) as rejected_count",
            )
            ->first();

        return [
            'pending' => (int) ($row->pending_count ?? 0),
            'approved' => (int) ($row->approved_count ?? 0),
            'rejected' => (int) ($row->rejected_count ?? 0),
        ];
    }

    public function hasOverlappingActiveLeave(
        int $studentId,
        int $sectionId,
        string $fromDate,
        string $toDate,
        ?int $ignoreLeaveId = null,
    ): bool {
        $query = $this->query()
            ->where('student_id', $studentId)
            ->where('section_id', $sectionId)
            ->whereIn('status', [
                LeaveRequestStatus::Pending->value,
                LeaveRequestStatus::Approved->value,
            ])
            ->whereDate('from_date', '<=', $toDate)
            ->whereDate('to_date', '>=', $fromDate);

        if ($ignoreLeaveId !== null) {
            $query->where('id', '!=', $ignoreLeaveId);
        }

        return $query->exists();
    }

    public function create(array $attributes): LeaveRequest
    {
        /** @var LeaveRequest $leave */
        $leave = $this->query()->create($attributes);

        return $leave->loadMissing(['student.department', 'section.course', 'section.semester', 'section.teacher']);
    }

    public function update(LeaveRequest $leaveRequest, array $attributes): LeaveRequest
    {
        $leaveRequest->fill($attributes);
        $leaveRequest->save();

        return $leaveRequest->loadMissing(['student.department', 'section.course', 'section.semester', 'section.teacher', 'reviewer']);
    }

    /**
     * @param  Builder<LeaveRequest>                                                    $query
     * @param  array{status?: string|null, section_id?: int|null, search?: string|null} $filters
     * @return LengthAwarePaginator<int, LeaveRequest>
     */
    private function applyQueueFilters(Builder $query, array $filters, ?int $perPage): LengthAwarePaginator
    {
        $status = isset($filters['status']) ? trim((string) $filters['status']) : '';
        if ($status !== '' && LeaveRequestStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        if (! empty($filters['section_id'])) {
            $query->where('section_id', (int) $filters['section_id']);
        }

        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(static function (Builder $builder) use ($like): void {
                $builder->whereHas('student', static function (Builder $studentQuery) use ($like): void {
                    $studentQuery->where('name', 'like', $like)
                        ->orWhere('roll_number', 'like', $like);
                })->orWhere('reason', 'like', $like);
            });
        }

        $query->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        return $this->paginateQuery($query, $perPage);
    }
}
