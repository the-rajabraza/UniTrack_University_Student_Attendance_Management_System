<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Repositories\Contracts\AttendanceRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Eloquent implementation of `AttendanceRepositoryInterface` with SQL-aggregated
 * status summary queries (`SUM(CASE WHEN ...)` — zero PHP-loop N+1 loading).
 *
 * @extends BaseRepository<Attendance>
 */
final class EloquentAttendanceRepository extends BaseRepository implements AttendanceRepositoryInterface
{
    protected function query(): Builder
    {
        return Attendance::query();
    }

    public function getKeyedByStudentForSession(int $classSessionId): Collection
    {
        return $this->query()
            ->with(['marker'])
            ->where('class_session_id', $classSessionId)
            ->get()
            ->keyBy('student_id');
    }

    public function findBySessionAndStudent(int $classSessionId, int $studentId): ?Attendance
    {
        /** @var Attendance|null $attendance */
        $attendance = $this->query()
            ->where('class_session_id', $classSessionId)
            ->where('student_id', $studentId)
            ->first();

        return $attendance;
    }

    public function create(array $attributes): Attendance
    {
        /** @var Attendance $attendance */
        $attendance = $this->query()->create($attributes);

        return $attendance;
    }

    public function update(Attendance $attendance, array $attributes): Attendance
    {
        $attendance->fill($attributes);
        $attendance->save();

        return $attendance;
    }

    public function getStudentSectionCounts(int $studentId, int $sectionId): array
    {
        $row = DB::table('attendances')
            ->join('class_sessions', 'attendances.class_session_id', '=', 'class_sessions.id')
            ->where('attendances.student_id', $studentId)
            ->where('class_sessions.section_id', $sectionId)
            ->whereNotNull('class_sessions.marked_at')
            ->selectRaw(
                "COUNT(*) as total_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END), 0) as present_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END), 0) as late_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'leave' THEN 1 ELSE 0 END), 0) as leave_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END), 0) as absent_count",
            )
            ->first();

        return [
            'total' => (int) ($row->total_count ?? 0),
            'present' => (int) ($row->present_count ?? 0),
            'late' => (int) ($row->late_count ?? 0),
            'leave' => (int) ($row->leave_count ?? 0),
            'absent' => (int) ($row->absent_count ?? 0),
        ];
    }

    public function getGroupedCountsForStudent(int $studentId, array $sectionIds): array
    {
        if ($sectionIds === []) {
            return [];
        }

        $rows = DB::table('attendances')
            ->join('class_sessions', 'attendances.class_session_id', '=', 'class_sessions.id')
            ->where('attendances.student_id', $studentId)
            ->whereIn('class_sessions.section_id', $sectionIds)
            ->whereNotNull('class_sessions.marked_at')
            ->groupBy('class_sessions.section_id')
            ->selectRaw(
                "class_sessions.section_id as section_id,
                COUNT(*) as total_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END), 0) as present_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END), 0) as late_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'leave' THEN 1 ELSE 0 END), 0) as leave_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END), 0) as absent_count",
            )
            ->get();

        $grouped = [];

        foreach ($rows as $row) {
            $grouped[(int) $row->section_id] = [
                'total' => (int) $row->total_count,
                'present' => (int) $row->present_count,
                'late' => (int) $row->late_count,
                'leave' => (int) $row->leave_count,
                'absent' => (int) $row->absent_count,
            ];
        }

        return $grouped;
    }

    public function getGroupedCountsForSection(int $sectionId): array
    {
        $rows = DB::table('attendances')
            ->join('class_sessions', 'attendances.class_session_id', '=', 'class_sessions.id')
            ->where('class_sessions.section_id', $sectionId)
            ->whereNotNull('class_sessions.marked_at')
            ->groupBy('attendances.student_id')
            ->selectRaw(
                "attendances.student_id as student_id,
                COUNT(*) as total_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END), 0) as present_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END), 0) as late_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'leave' THEN 1 ELSE 0 END), 0) as leave_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END), 0) as absent_count",
            )
            ->get();

        $grouped = [];

        foreach ($rows as $row) {
            $grouped[(int) $row->student_id] = [
                'total' => (int) $row->total_count,
                'present' => (int) $row->present_count,
                'late' => (int) $row->late_count,
                'leave' => (int) $row->leave_count,
                'absent' => (int) $row->absent_count,
            ];
        }

        return $grouped;
    }

    public function getStudentHistoryForSection(int $studentId, int $sectionId): Collection
    {
        return ClassSession::query()
            ->where('section_id', $sectionId)
            ->whereNotNull('marked_at')
            ->with([
                'attendances' => static function ($query) use ($studentId): void {
                    $query->where('student_id', $studentId)->with('marker');
                },
            ])
            ->orderByDesc('session_date')
            ->orderByDesc('start_time')
            ->get();
    }
}
