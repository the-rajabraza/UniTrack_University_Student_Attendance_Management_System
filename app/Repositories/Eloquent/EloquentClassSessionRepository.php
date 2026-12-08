<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveRequestStatus;
use App\Models\ClassSession;
use App\Models\LeaveRequest;
use App\Repositories\Contracts\ClassSessionRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Eloquent implementation of `ClassSessionRepositoryInterface`.
 *
 * @extends BaseRepository<ClassSession>
 */
final class EloquentClassSessionRepository extends BaseRepository implements ClassSessionRepositoryInterface
{
    protected function query(): Builder
    {
        return ClassSession::query();
    }

    public function findWithContext(int $sessionId): ?ClassSession
    {
        /** @var ClassSession|null $session */
        $session = $this->query()
            ->with(['section.course.department', 'section.semester', 'section.teacher', 'creator'])
            ->find($sessionId);

        return $session;
    }

    public function loadContext(ClassSession $session): ClassSession
    {
        return $session->loadMissing([
            'section.course.department',
            'section.semester',
            'section.teacher',
            'creator',
        ]);
    }

    public function getTimelineForSection(int $sectionId): Collection
    {
        return $this->withStatusCounts($this->query())
            ->with(['creator'])
            ->where('section_id', $sectionId)
            ->orderByDesc('session_date')
            ->orderByDesc('start_time')
            ->get();
    }

    public function paginateForSection(int $sectionId, ?int $perPage = null): LengthAwarePaginator
    {
        $query = $this->withStatusCounts($this->query())
            ->with(['creator'])
            ->where('section_id', $sectionId)
            ->orderByDesc('session_date')
            ->orderByDesc('start_time');

        return $this->paginateQuery($query, $perPage);
    }

    public function existsSlotCollision(
        int $sectionId,
        string $sessionDate,
        string $startTime,
        ?int $ignoreSessionId = null,
    ): bool {
        $normalizedTime = strlen($startTime) === 5 ? $startTime . ':00' : $startTime;

        $query = $this->query()
            ->where('section_id', $sectionId)
            ->whereDate('session_date', $sessionDate)
            ->where('start_time', $normalizedTime);

        if ($ignoreSessionId !== null) {
            $query->where('id', '!=', $ignoreSessionId);
        }

        return $query->exists();
    }

    public function hasAttendances(ClassSession $session): bool
    {
        return $session->attendances()->exists();
    }

    public function create(array $attributes): ClassSession
    {
        /** @var ClassSession $session */
        $session = $this->query()->create($attributes);

        return $this->loadContext($session);
    }

    public function update(ClassSession $session, array $attributes): ClassSession
    {
        $session->fill($attributes);
        $session->save();

        return $this->loadContext($session);
    }

    public function delete(ClassSession $session): void
    {
        $session->delete();
    }

    public function setInitialMarkedAt(ClassSession $session, CarbonInterface $markedAt): ClassSession
    {
        if ($session->marked_at === null) {
            $session->marked_at = $markedAt;
            $session->save();
        }

        return $session;
    }

    public function setLockState(ClassSession $session, bool $locked): ClassSession
    {
        $session->is_locked = $locked;
        $session->save();

        return $session;
    }

    public function getApprovedLeavesForSessionDate(int $sectionId, string $sessionDate): Collection
    {
        return LeaveRequest::query()
            ->where('section_id', $sectionId)
            ->where('status', LeaveRequestStatus::Approved)
            ->whereDate('from_date', '<=', $sessionDate)
            ->whereDate('to_date', '>=', $sessionDate)
            ->get()
            ->keyBy('student_id');
    }

    public function getSessionsInDateRange(int $sectionId, string $fromDate, string $toDate): Collection
    {
        return $this->query()
            ->where('section_id', $sectionId)
            ->whereDate('session_date', '>=', $fromDate)
            ->whereDate('session_date', '<=', $toDate)
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->get();
    }

    public function getRecentForTeacher(int $teacherId, ?int $semesterId = null, int $limit = 6): Collection
    {
        $query = $this->withStatusCounts($this->query())
            ->with(['section.course', 'section.semester'])
            ->whereHas('section', static function (Builder $sectionQuery) use ($teacherId, $semesterId): void {
                $sectionQuery->where('teacher_id', $teacherId)
                    ->where('is_active', true);

                if ($semesterId !== null) {
                    $sectionQuery->where('semester_id', $semesterId);
                }
            })
            ->orderByDesc('session_date')
            ->orderByDesc('start_time')
            ->limit(max(1, min($limit, 30)));

        return $query->get();
    }

    /**
     * Attach single-query per-status headcount subqueries onto a ClassSession builder.
     *
     * @param  Builder<ClassSession> $query
     * @return Builder<ClassSession>
     */
    private function withStatusCounts(Builder $query): Builder
    {
        return $query->withCount([
            'attendances',
            'attendances as present_count' => static fn (Builder $q) => $q->where('status', AttendanceStatus::Present),
            'attendances as absent_count' => static fn (Builder $q) => $q->where('status', AttendanceStatus::Absent),
            'attendances as late_count' => static fn (Builder $q) => $q->where('status', AttendanceStatus::Late),
            'attendances as leave_count' => static fn (Builder $q) => $q->where('status', AttendanceStatus::Leave),
        ]);
    }
}
