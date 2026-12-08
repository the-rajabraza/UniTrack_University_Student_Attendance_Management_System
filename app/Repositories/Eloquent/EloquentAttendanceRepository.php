<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\Report\ReportFilterData;
use App\Enums\EnrollmentStatus;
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

    public function getRecentForStudent(int $studentId, int $limit = 8): Collection
    {
        return $this->query()
            ->with(['classSession.section.course', 'classSession.section.semester'])
            ->where('student_id', $studentId)
            ->whereHas('classSession', static fn (Builder $q) => $q->whereNotNull('marked_at'))
            ->orderByDesc('marked_at')
            ->orderByDesc('id')
            ->limit(max(1, min($limit, 50)))
            ->get();
    }

    public function getUniversityAnalytics(?int $semesterId = null, int $trendDays = 30): array
    {
        // 1. University-wide status breakdown
        $totalsQuery = DB::table('attendances')
            ->join('class_sessions', 'attendances.class_session_id', '=', 'class_sessions.id')
            ->join('sections', 'class_sessions.section_id', '=', 'sections.id')
            ->whereNotNull('class_sessions.marked_at');

        if ($semesterId !== null) {
            $totalsQuery->where('sections.semester_id', $semesterId);
        }

        $totalsRow = $totalsQuery->selectRaw(
            "COUNT(*) as total_count,
            COALESCE(SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END), 0) as present_count,
            COALESCE(SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END), 0) as late_count,
            COALESCE(SUM(CASE WHEN attendances.status = 'leave' THEN 1 ELSE 0 END), 0) as leave_count,
            COALESCE(SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END), 0) as absent_count",
        )->first();

        $statusCounts = [
            'total' => (int) ($totalsRow->total_count ?? 0),
            'present' => (int) ($totalsRow->present_count ?? 0),
            'late' => (int) ($totalsRow->late_count ?? 0),
            'leave' => (int) ($totalsRow->leave_count ?? 0),
            'absent' => (int) ($totalsRow->absent_count ?? 0),
        ];

        // 2. Department-wise grouped comparison
        $deptQuery = DB::table('departments')
            ->leftJoin('courses', 'courses.department_id', '=', 'departments.id')
            ->leftJoin('sections', static function ($join) use ($semesterId): void {
                $join->on('sections.course_id', '=', 'courses.id');
                if ($semesterId !== null) {
                    $join->where('sections.semester_id', '=', $semesterId);
                }
            })
            ->leftJoin('class_sessions', static function ($join): void {
                $join->on('class_sessions.section_id', '=', 'sections.id')
                    ->whereNotNull('class_sessions.marked_at');
            })
            ->leftJoin('attendances', 'attendances.class_session_id', '=', 'class_sessions.id')
            ->where('departments.is_active', true)
            ->groupBy('departments.id', 'departments.code', 'departments.name')
            ->orderBy('departments.code')
            ->selectRaw(
                "departments.id as department_id,
                departments.code,
                departments.name,
                COUNT(attendances.id) as total_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END), 0) as present_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END), 0) as late_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'leave' THEN 1 ELSE 0 END), 0) as leave_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END), 0) as absent_count",
            )
            ->get();

        $departmentRows = [];
        foreach ($deptQuery as $row) {
            $departmentRows[] = [
                'department_id' => (int) $row->department_id,
                'code' => (string) $row->code,
                'name' => (string) $row->name,
                'total' => (int) $row->total_count,
                'present' => (int) $row->present_count,
                'late' => (int) $row->late_count,
                'leave' => (int) $row->leave_count,
                'absent' => (int) $row->absent_count,
            ];
        }

        // 3. Last N-day attendance trend (grouped by session_date)
        $sinceDate = now()->subDays(max(1, $trendDays - 1))->toDateString();
        $trendQuery = DB::table('attendances')
            ->join('class_sessions', 'attendances.class_session_id', '=', 'class_sessions.id')
            ->join('sections', 'class_sessions.section_id', '=', 'sections.id')
            ->whereNotNull('class_sessions.marked_at')
            ->whereDate('class_sessions.session_date', '>=', $sinceDate);

        if ($semesterId !== null) {
            $trendQuery->where('sections.semester_id', $semesterId);
        }

        $trendRaw = $trendQuery
            ->groupBy('class_sessions.session_date')
            ->orderBy('class_sessions.session_date')
            ->selectRaw(
                "class_sessions.session_date as session_date,
                COUNT(*) as total_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END), 0) as present_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END), 0) as late_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'leave' THEN 1 ELSE 0 END), 0) as leave_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END), 0) as absent_count",
            )
            ->get();

        $trendRows = [];
        foreach ($trendRaw as $row) {
            $trendRows[] = [
                'date' => (string) $row->session_date,
                'total' => (int) $row->total_count,
                'present' => (int) $row->present_count,
                'late' => (int) $row->late_count,
                'leave' => (int) $row->leave_count,
                'absent' => (int) $row->absent_count,
            ];
        }

        // 4. Per active enrollment totals for shortage case counts & top shortage sections
        $enrollQuery = DB::table('enrollments')
            ->join('sections', 'enrollments.section_id', '=', 'sections.id')
            ->join('courses', 'sections.course_id', '=', 'courses.id')
            ->leftJoin('users as teachers', 'sections.teacher_id', '=', 'teachers.id')
            ->leftJoin('class_sessions', static function ($join): void {
                $join->on('class_sessions.section_id', '=', 'sections.id')
                    ->whereNotNull('class_sessions.marked_at');
            })
            ->leftJoin('attendances', static function ($join): void {
                $join->on('attendances.class_session_id', '=', 'class_sessions.id')
                    ->on('attendances.student_id', '=', 'enrollments.student_id');
            })
            ->where('enrollments.status', EnrollmentStatus::Active->value)
            ->where('sections.is_active', true);

        if ($semesterId !== null) {
            $enrollQuery->where('sections.semester_id', $semesterId);
        }

        $enrollRaw = $enrollQuery
            ->groupBy('sections.id', 'courses.code', 'sections.name', 'teachers.name', 'enrollments.student_id')
            ->selectRaw(
                "sections.id as section_id,
                courses.code as course_code,
                sections.name as section_name,
                teachers.name as teacher_name,
                enrollments.student_id as student_id,
                COUNT(attendances.id) as total_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END), 0) as present_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END), 0) as late_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'leave' THEN 1 ELSE 0 END), 0) as leave_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END), 0) as absent_count",
            )
            ->get();

        $enrollmentRows = [];
        foreach ($enrollRaw as $row) {
            $enrollmentRows[] = [
                'section_id' => (int) $row->section_id,
                'course_code' => (string) $row->course_code,
                'section_name' => (string) $row->section_name,
                'teacher_name' => $row->teacher_name !== null ? (string) $row->teacher_name : null,
                'student_id' => (int) $row->student_id,
                'total' => (int) $row->total_count,
                'present' => (int) $row->present_count,
                'late' => (int) $row->late_count,
                'leave' => (int) $row->leave_count,
                'absent' => (int) $row->absent_count,
            ];
        }

        return [
            'status_counts' => $statusCounts,
            'department_rows' => $departmentRows,
            'trend_rows' => $trendRows,
            'enrollment_rows' => $enrollmentRows,
        ];
    }

    public function getTeacherAnalytics(int $teacherId, ?int $semesterId = null): array
    {
        $totalsQuery = DB::table('attendances')
            ->join('class_sessions', 'attendances.class_session_id', '=', 'class_sessions.id')
            ->join('sections', 'class_sessions.section_id', '=', 'sections.id')
            ->where('sections.teacher_id', $teacherId)
            ->where('sections.is_active', true)
            ->whereNotNull('class_sessions.marked_at');

        if ($semesterId !== null) {
            $totalsQuery->where('sections.semester_id', $semesterId);
        }

        $totalsRow = $totalsQuery->selectRaw(
            "COUNT(*) as total_count,
            COALESCE(SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END), 0) as present_count,
            COALESCE(SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END), 0) as late_count,
            COALESCE(SUM(CASE WHEN attendances.status = 'leave' THEN 1 ELSE 0 END), 0) as leave_count,
            COALESCE(SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END), 0) as absent_count",
        )->first();

        $statusCounts = [
            'total' => (int) ($totalsRow->total_count ?? 0),
            'present' => (int) ($totalsRow->present_count ?? 0),
            'late' => (int) ($totalsRow->late_count ?? 0),
            'leave' => (int) ($totalsRow->leave_count ?? 0),
            'absent' => (int) ($totalsRow->absent_count ?? 0),
        ];

        $sectionQuery = DB::table('sections')
            ->join('courses', 'sections.course_id', '=', 'courses.id')
            ->leftJoin('class_sessions', static function ($join): void {
                $join->on('class_sessions.section_id', '=', 'sections.id')
                    ->whereNotNull('class_sessions.marked_at');
            })
            ->leftJoin('attendances', 'attendances.class_session_id', '=', 'class_sessions.id')
            ->where('sections.teacher_id', $teacherId)
            ->where('sections.is_active', true);

        if ($semesterId !== null) {
            $sectionQuery->where('sections.semester_id', $semesterId);
        }

        $sectionRaw = $sectionQuery
            ->groupBy('sections.id', 'courses.code', 'sections.name')
            ->orderBy('courses.code')
            ->orderBy('sections.name')
            ->selectRaw(
                "sections.id as section_id,
                courses.code as course_code,
                sections.name as section_name,
                COUNT(attendances.id) as total_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END), 0) as present_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END), 0) as late_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'leave' THEN 1 ELSE 0 END), 0) as leave_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END), 0) as absent_count",
            )
            ->get();

        $sectionRows = [];
        foreach ($sectionRaw as $row) {
            $sectionRows[] = [
                'section_id' => (int) $row->section_id,
                'course_code' => (string) $row->course_code,
                'section_name' => (string) $row->section_name,
                'total' => (int) $row->total_count,
                'present' => (int) $row->present_count,
                'late' => (int) $row->late_count,
                'leave' => (int) $row->leave_count,
                'absent' => (int) $row->absent_count,
            ];
        }

        $enrollQuery = DB::table('enrollments')
            ->join('sections', 'enrollments.section_id', '=', 'sections.id')
            ->join('courses', 'sections.course_id', '=', 'courses.id')
            ->join('users as students', 'enrollments.student_id', '=', 'students.id')
            ->leftJoin('class_sessions', static function ($join): void {
                $join->on('class_sessions.section_id', '=', 'sections.id')
                    ->whereNotNull('class_sessions.marked_at');
            })
            ->leftJoin('attendances', static function ($join): void {
                $join->on('attendances.class_session_id', '=', 'class_sessions.id')
                    ->on('attendances.student_id', '=', 'enrollments.student_id');
            })
            ->where('sections.teacher_id', $teacherId)
            ->where('sections.is_active', true)
            ->where('enrollments.status', EnrollmentStatus::Active->value);

        if ($semesterId !== null) {
            $enrollQuery->where('sections.semester_id', $semesterId);
        }

        $enrollRaw = $enrollQuery
            ->groupBy('sections.id', 'courses.code', 'sections.name', 'students.id', 'students.name', 'students.roll_number')
            ->selectRaw(
                "sections.id as section_id,
                courses.code as course_code,
                sections.name as section_name,
                students.id as student_id,
                students.name as student_name,
                students.roll_number as roll_number,
                COUNT(attendances.id) as total_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END), 0) as present_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END), 0) as late_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'leave' THEN 1 ELSE 0 END), 0) as leave_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END), 0) as absent_count",
            )
            ->get();

        $enrollmentRows = [];
        foreach ($enrollRaw as $row) {
            $enrollmentRows[] = [
                'section_id' => (int) $row->section_id,
                'course_code' => (string) $row->course_code,
                'section_name' => (string) $row->section_name,
                'student_id' => (int) $row->student_id,
                'student_name' => (string) $row->student_name,
                'roll_number' => (string) ($row->roll_number ?? ''),
                'total' => (int) $row->total_count,
                'present' => (int) $row->present_count,
                'late' => (int) $row->late_count,
                'leave' => (int) $row->leave_count,
                'absent' => (int) $row->absent_count,
            ];
        }

        return [
            'status_counts' => $statusCounts,
            'section_rows' => $sectionRows,
            'enrollment_rows' => $enrollmentRows,
        ];
    }

    public function getFilteredSummaryRows(
        ReportFilterData $filter,
        ?int $forcedTeacherId = null,
        ?int $forcedStudentId = null,
    ): array {
        $query = DB::table('enrollments')
            ->join('users as students', 'enrollments.student_id', '=', 'students.id')
            ->join('sections', 'enrollments.section_id', '=', 'sections.id')
            ->join('courses', 'sections.course_id', '=', 'courses.id')
            ->join('departments', 'courses.department_id', '=', 'departments.id')
            ->join('semesters', 'sections.semester_id', '=', 'semesters.id')
            ->leftJoin('users as teachers', 'sections.teacher_id', '=', 'teachers.id')
            ->leftJoin('class_sessions', static function ($join) use ($filter): void {
                $join->on('class_sessions.section_id', '=', 'sections.id')
                    ->whereNotNull('class_sessions.marked_at');

                if ($filter->dateFrom !== null) {
                    $join->whereDate('class_sessions.session_date', '>=', $filter->dateFrom);
                }

                if ($filter->dateTo !== null) {
                    $join->whereDate('class_sessions.session_date', '<=', $filter->dateTo);
                }
            })
            ->leftJoin('attendances', static function ($join): void {
                $join->on('attendances.class_session_id', '=', 'class_sessions.id')
                    ->on('attendances.student_id', '=', 'enrollments.student_id');
            })
            ->where('enrollments.status', EnrollmentStatus::Active->value);

        if ($forcedTeacherId !== null) {
            $query->where('sections.teacher_id', $forcedTeacherId);
        }

        if ($forcedStudentId !== null) {
            $query->where('enrollments.student_id', $forcedStudentId);
        } elseif ($filter->studentId !== null) {
            $query->where('enrollments.student_id', $filter->studentId);
        }

        if ($filter->semesterId !== null) {
            $query->where('sections.semester_id', $filter->semesterId);
        }

        if ($filter->departmentId !== null) {
            $query->where('courses.department_id', $filter->departmentId);
        }

        if ($filter->courseId !== null) {
            $query->where('sections.course_id', $filter->courseId);
        }

        if ($filter->sectionId !== null) {
            $query->where('sections.id', $filter->sectionId);
        }

        if ($filter->search !== null && trim($filter->search) !== '') {
            $like = '%' . trim($filter->search) . '%';
            $query->where(static function ($sub) use ($like): void {
                $sub->where('students.name', 'like', $like)
                    ->orWhere('students.roll_number', 'like', $like)
                    ->orWhere('courses.code', 'like', $like)
                    ->orWhere('courses.title', 'like', $like)
                    ->orWhere('sections.name', 'like', $like);
            });
        }

        $rawRows = $query
            ->groupBy(
                'enrollments.id',
                'students.id',
                'students.name',
                'students.roll_number',
                'students.email',
                'departments.id',
                'departments.code',
                'departments.name',
                'semesters.id',
                'semesters.name',
                'courses.id',
                'courses.code',
                'courses.title',
                'sections.id',
                'sections.name',
                'teachers.name',
            )
            ->selectRaw(
                "enrollments.id as enrollment_id,
                students.id as student_id,
                students.name as student_name,
                students.roll_number as roll_number,
                students.email as student_email,
                departments.id as department_id,
                departments.code as department_code,
                departments.name as department_name,
                semesters.id as semester_id,
                semesters.name as semester_name,
                courses.id as course_id,
                courses.code as course_code,
                courses.title as course_title,
                sections.id as section_id,
                sections.name as section_name,
                teachers.name as teacher_name,
                COUNT(attendances.id) as total_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'present' THEN 1 ELSE 0 END), 0) as present_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END), 0) as late_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'leave' THEN 1 ELSE 0 END), 0) as leave_count,
                COALESCE(SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END), 0) as absent_count",
            )
            ->get();

        $rows = [];
        foreach ($rawRows as $row) {
            $rows[] = [
                'enrollment_id' => (int) $row->enrollment_id,
                'student_id' => (int) $row->student_id,
                'student_name' => (string) $row->student_name,
                'roll_number' => (string) ($row->roll_number ?? ''),
                'student_email' => $row->student_email !== null ? (string) $row->student_email : null,
                'department_id' => (int) $row->department_id,
                'department_code' => (string) $row->department_code,
                'department_name' => (string) $row->department_name,
                'semester_id' => (int) $row->semester_id,
                'semester_name' => (string) $row->semester_name,
                'course_id' => (int) $row->course_id,
                'course_code' => (string) $row->course_code,
                'course_title' => (string) $row->course_title,
                'section_id' => (int) $row->section_id,
                'section_name' => (string) $row->section_name,
                'teacher_name' => $row->teacher_name !== null ? (string) $row->teacher_name : null,
                'total' => (int) $row->total_count,
                'present' => (int) $row->present_count,
                'late' => (int) $row->late_count,
                'leave' => (int) $row->leave_count,
                'absent' => (int) $row->absent_count,
            ];
        }

        return $rows;
    }
}
