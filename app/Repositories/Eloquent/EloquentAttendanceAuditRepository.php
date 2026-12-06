<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\AttendanceAuditAction;
use App\Models\AttendanceAudit;
use App\Repositories\Contracts\AttendanceAuditRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Append-only Eloquent implementation of `AttendanceAuditRepositoryInterface`.
 *
 * @extends BaseRepository<AttendanceAudit>
 */
final class EloquentAttendanceAuditRepository extends BaseRepository implements AttendanceAuditRepositoryInterface
{
    protected function query(): Builder
    {
        return AttendanceAudit::query();
    }

    public function record(array $attributes): AttendanceAudit
    {
        /** @var AttendanceAudit $audit */
        $audit = $this->query()->create($attributes);

        return $audit;
    }

    public function recordMany(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $this->query()->insert($rows);
    }

    public function paginateFiltered(array $filters = [], ?int $perPage = null): LengthAwarePaginator
    {
        $query = $this->query()->with([
            'actor',
            'attendance.student',
            'attendance.classSession.section.course',
            'attendance.classSession.section.semester',
        ]);

        if (! empty($filters['teacher_id'])) {
            $teacherId = (int) $filters['teacher_id'];
            $query->whereHas('attendance.classSession.section', static function (Builder $sectionQuery) use ($teacherId): void {
                $sectionQuery->where('teacher_id', $teacherId);
            });
        }

        if (! empty($filters['section_id'])) {
            $sectionId = (int) $filters['section_id'];
            $query->whereHas('attendance.classSession', static function (Builder $sessionQuery) use ($sectionId): void {
                $sessionQuery->where('section_id', $sectionId);
            });
        }

        $action = isset($filters['action']) ? trim((string) $filters['action']) : '';
        if ($action !== '' && AttendanceAuditAction::tryFrom($action) !== null) {
            $query->where('action', $action);
        }

        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(static function (Builder $builder) use ($like): void {
                $builder->whereHas('attendance.student', static function (Builder $studentQuery) use ($like): void {
                    $studentQuery->where('name', 'like', $like)
                        ->orWhere('roll_number', 'like', $like);
                })->orWhereHas('actor', static function (Builder $actorQuery) use ($like): void {
                    $actorQuery->where('name', 'like', $like)
                        ->orWhere('employee_id', 'like', $like);
                })->orWhere('reason', 'like', $like);
            });
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', (string) $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', (string) $filters['date_to']);
        }

        $query->orderByDesc('created_at')->orderByDesc('id');

        return $this->paginateQuery($query, $perPage);
    }

    public function getRecentForSession(int $classSessionId, int $limit = 50): Collection
    {
        return $this->query()
            ->with(['actor', 'attendance.student'])
            ->whereHas('attendance', static function (Builder $attendanceQuery) use ($classSessionId): void {
                $attendanceQuery->where('class_session_id', $classSessionId);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(max(1, min($limit, 200)))
            ->get();
    }
}
