<?php

declare(strict_types=1);

namespace App\Services\Leave;

use App\DTOs\Attendance\AttendanceSummaryData;
use App\DTOs\Leave\LeaveDecisionData;
use App\DTOs\Leave\LeaveSubmissionData;
use App\Enums\AttendanceAuditAction;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\LeaveRequestStatus;
use App\Events\LeaveRequestDecided;
use App\Exceptions\InvalidDomainTransitionException;
use App\Models\Enrollment;
use App\Models\LeaveRequest;
use App\Models\Section;
use App\Models\User;
use App\Notifications\LeaveRequestSubmittedNotification;
use App\Repositories\Contracts\AttendanceAuditRepositoryInterface;
use App\Repositories\Contracts\AttendanceRepositoryInterface;
use App\Repositories\Contracts\ClassSessionRepositoryInterface;
use App\Repositories\Contracts\EnrollmentRepositoryInterface;
use App\Repositories\Contracts\LeaveRequestRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Services\Attendance\AttendanceCalculationService;
use App\Services\Attendance\ShortageDetectionService;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Orchestrates the complete Student leave lifecycle: validated submission,
 * overlap protection, pending cancellation, Teacher/Admin approve/reject review,
 * atomic attendance & audit sync (`leave_synced`), and Email-only notifications.
 */
final readonly class LeaveRequestService
{
    public const MAX_LEAVE_SPAN_DAYS = 14;

    public const PAST_SUBMISSION_WINDOW_DAYS = 7;

    public const FUTURE_SUBMISSION_WINDOW_DAYS = 60;

    public function __construct(
        private LeaveRequestRepositoryInterface $leaveRepository,
        private EnrollmentRepositoryInterface $enrollmentRepository,
        private SectionRepositoryInterface $sectionRepository,
        private ClassSessionRepositoryInterface $classSessionRepository,
        private AttendanceRepositoryInterface $attendanceRepository,
        private AttendanceAuditRepositoryInterface $auditRepository,
        private AttendanceCalculationService $calculationService,
        private ShortageDetectionService $shortageDetectionService,
    ) {}

    /**
     * Gather paginated leave history and active enrollments for a Student.
     *
     * @return array{
     *     leaves: LengthAwarePaginator<int, LeaveRequest>,
     *     enrollments: Collection<int, Enrollment>,
     *     statuses: list<LeaveRequestStatus>
     * }
     */
    public function getStudentOverview(int $studentId, ?string $status = null): array
    {
        return [
            'leaves' => $this->leaveRepository->paginateForStudent($studentId, $status),
            'enrollments' => $this->enrollmentRepository->getActiveForStudent($studentId),
            'statuses' => LeaveRequestStatus::cases(),
        ];
    }

    /**
     * Gather active enrolled sections and safe date bounds for the Student leave form.
     *
     * @return array{
     *     enrollments: Collection<int, Enrollment>,
     *     minDate: string,
     *     maxDate: string,
     *     defaultDate: string,
     *     maxSpanDays: int
     * }
     */
    public function getStudentCreatePayload(int $studentId): array
    {
        return [
            'enrollments' => $this->enrollmentRepository->getActiveForStudent($studentId),
            'minDate' => now()->subDays(self::PAST_SUBMISSION_WINDOW_DAYS)->toDateString(),
            'maxDate' => now()->addDays(self::FUTURE_SUBMISSION_WINDOW_DAYS)->toDateString(),
            'defaultDate' => now()->toDateString(),
            'maxSpanDays' => self::MAX_LEAVE_SPAN_DAYS,
        ];
    }

    /**
     * Submit a new Student leave request inside a transaction and email the section's
     * assigned Teacher strictly when the Teacher has an email address on file.
     */
    public function submit(LeaveSubmissionData $data): LeaveRequest
    {
        $leave = DB::transaction(function () use ($data): LeaveRequest {
            $enrollment = $this->enrollmentRepository->findBySectionAndStudent($data->sectionId, $data->studentId);

            if ($enrollment === null || $enrollment->status !== EnrollmentStatus::Active) {
                throw new InvalidDomainTransitionException('You can only request leave for course sections where you hold an active enrollment.');
            }

            $from = Carbon::createFromFormat('Y-m-d', $data->fromDate)->startOfDay();
            $to = Carbon::createFromFormat('Y-m-d', $data->toDate)->startOfDay();

            if ($to->lessThan($from)) {
                throw new InvalidDomainTransitionException('Leave end date must be on or after the start date.');
            }

            if (($from->diffInDays($to) + 1) > self::MAX_LEAVE_SPAN_DAYS) {
                throw new InvalidDomainTransitionException(
                    sprintf('A single leave request cannot exceed %d calendar days.', self::MAX_LEAVE_SPAN_DAYS),
                );
            }

            if ($this->leaveRepository->hasOverlappingActiveLeave($data->studentId, $data->sectionId, $data->fromDate, $data->toDate)) {
                throw new InvalidDomainTransitionException(
                    'You already have a pending or approved leave request overlapping these dates for this section.',
                );
            }

            return $this->leaveRepository->create([
                'student_id' => $data->studentId,
                'section_id' => $data->sectionId,
                'from_date' => $data->fromDate,
                'to_date' => $data->toDate,
                'reason' => $data->reason,
                'status' => LeaveRequestStatus::Pending,
            ]);
        });

        $this->notifyAssignedTeacherOfSubmission($leave);

        return $leave;
    }

    /**
     * Cancel a Student's own pending leave request using a pessimistic row lock.
     */
    public function cancel(LeaveRequest $leaveRequest, User $actor): LeaveRequest
    {
        return DB::transaction(function () use ($leaveRequest, $actor): LeaveRequest {
            $locked = $this->leaveRepository->findForUpdate($leaveRequest->id);

            if ($locked === null) {
                throw new InvalidDomainTransitionException('Leave request could not be found.');
            }

            if ($locked->student_id !== $actor->id) {
                throw new InvalidDomainTransitionException('You may only cancel your own leave requests.');
            }

            if ($locked->status !== LeaveRequestStatus::Pending) {
                throw InvalidDomainTransitionException::fromTo('Leave Request', $locked->status->value, LeaveRequestStatus::Cancelled->value);
            }

            return $this->leaveRepository->update($locked, [
                'status' => LeaveRequestStatus::Cancelled,
            ]);
        });
    }

    /**
     * Load Teacher leave review queue with batch-computed student attendance percentages (zero N+1).
     *
     * @param array{status?: string|null, section_id?: int|null, search?: string|null} $filters
     * @return array{
     *     leaves: LengthAwarePaginator<int, LeaveRequest>,
     *     tabCounts: array{pending: int, approved: int, rejected: int},
     *     sections: Collection<int, Section>,
     *     studentSummaries: array<string, AttendanceSummaryData>
     * }
     */
    public function getReviewQueueForTeacher(int $teacherId, array $filters = []): array
    {
        $teacherSections = $this->sectionRepository->getAssignedToTeacher($teacherId);
        $allowedIds = $teacherSections->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $requestedSectionId = isset($filters['section_id']) && $filters['section_id'] !== null
            ? (int) $filters['section_id']
            : null;

        if ($requestedSectionId !== null && ! in_array($requestedSectionId, $allowedIds, true)) {
            $requestedSectionId = null;
        }

        $leaves = $this->leaveRepository->paginateForTeacher($teacherId, [
            ...$filters,
            'section_id' => $requestedSectionId,
        ]);

        return [
            'leaves' => $leaves,
            'tabCounts' => $this->leaveRepository->countTabsForTeacher($teacherId),
            'sections' => $teacherSections,
            'studentSummaries' => $this->batchComputeSummariesForPage($leaves),
        ];
    }

    /**
     * Load global Administrator leave review queue with batch-computed student standings.
     *
     * @param array{status?: string|null, section_id?: int|null, search?: string|null} $filters
     * @return array{
     *     leaves: LengthAwarePaginator<int, LeaveRequest>,
     *     tabCounts: array{pending: int, approved: int, rejected: int},
     *     sections: Collection<int, Section>,
     *     studentSummaries: array<string, AttendanceSummaryData>
     * }
     */
    public function getReviewQueueForAdmin(array $filters = []): array
    {
        $leaves = $this->leaveRepository->paginateForAdmin($filters);

        return [
            'leaves' => $leaves,
            'tabCounts' => $this->leaveRepository->countTabsForAdmin(),
            'sections' => $this->sectionRepository->getAllWithCourse(),
            'studentSummaries' => $this->batchComputeSummariesForPage($leaves),
        ];
    }

    /**
     * Approve or reject a pending leave request inside an atomic transaction.
     *
     * Approval automatically synchronizes every matching `class_sessions` row within
     * `[from_date..to_date]` to `AttendanceStatus::Leave`, appends `leave_synced` entries
     * to `attendance_audits`, re-evaluates shortage status, and dispatches `LeaveRequestDecided`.
     *
     * @return array{leave: LeaveRequest, syncedSessionsCount: int}
     */
    public function decide(LeaveRequest $leaveRequest, LeaveDecisionData $data, User $actor): array
    {
        if (! in_array($data->decision, [LeaveRequestStatus::Approved, LeaveRequestStatus::Rejected], true)) {
            throw new InvalidDomainTransitionException('Leave decision must be either approved or rejected.');
        }

        $trimmedRemarks = $data->remarks !== null ? trim($data->remarks) : null;
        $normalizedRemarks = ($trimmedRemarks !== null && $trimmedRemarks !== '') ? $trimmedRemarks : null;

        if ($data->decision === LeaveRequestStatus::Rejected && ($normalizedRemarks === null || mb_strlen($normalizedRemarks) < 5)) {
            throw new InvalidDomainTransitionException('A rejection reason of at least 5 characters is required.');
        }

        $result = DB::transaction(function () use ($leaveRequest, $data, $actor, $normalizedRemarks): array {
            $locked = $this->leaveRepository->findForUpdate($leaveRequest->id);

            if ($locked === null) {
                throw new InvalidDomainTransitionException('Leave request could not be found.');
            }

            if (! $actor->isAdmin() && (! $actor->isTeacher() || $locked->section->teacher_id !== $actor->id)) {
                throw new InvalidDomainTransitionException('Only the assigned section instructor or an Administrator may review this leave request.');
            }

            if ($locked->status !== LeaveRequestStatus::Pending) {
                throw InvalidDomainTransitionException::fromTo('Leave Request', $locked->status->value, $data->decision->value);
            }

            $now = now();

            $updatedLeave = $this->leaveRepository->update($locked, [
                'status' => $data->decision,
                'reviewed_by' => $data->reviewerId,
                'reviewed_at' => $now,
                'review_remarks' => $normalizedRemarks,
            ]);

            $syncedSessionsCount = 0;

            if ($data->decision === LeaveRequestStatus::Approved) {
                $matchingSessions = $this->classSessionRepository->getSessionsInDateRange(
                    $updatedLeave->section_id,
                    $updatedLeave->from_date->toDateString(),
                    $updatedLeave->to_date->toDateString(),
                );

                $leaveRemark = sprintf('Approved Leave #%d', $updatedLeave->id);
                $auditReason = sprintf('Approved Leave Request #%d', $updatedLeave->id);

                foreach ($matchingSessions as $session) {
                    $existing = $this->attendanceRepository->findBySessionAndStudent(
                        $session->id,
                        $updatedLeave->student_id,
                    );

                    if ($existing === null) {
                        $attendance = $this->attendanceRepository->create([
                            'class_session_id' => $session->id,
                            'student_id' => $updatedLeave->student_id,
                            'marked_by' => $data->reviewerId,
                            'status' => AttendanceStatus::Leave,
                            'remarks' => $leaveRemark,
                            'marked_at' => $now,
                        ]);

                        $this->auditRepository->record([
                            'attendance_id' => $attendance->id,
                            'changed_by' => $data->reviewerId,
                            'action' => AttendanceAuditAction::LeaveSynced,
                            'old_status' => null,
                            'new_status' => AttendanceStatus::Leave,
                            'reason' => $auditReason,
                            'ip_address' => $data->ipAddress,
                            'created_at' => $now,
                        ]);

                        $syncedSessionsCount++;

                        continue;
                    }

                    if ($existing->status !== AttendanceStatus::Leave) {
                        $oldStatus = $existing->status;

                        $this->attendanceRepository->update($existing, [
                            'status' => AttendanceStatus::Leave,
                            'marked_by' => $data->reviewerId,
                            'remarks' => $leaveRemark,
                            'marked_at' => $now,
                        ]);

                        $this->auditRepository->record([
                            'attendance_id' => $existing->id,
                            'changed_by' => $data->reviewerId,
                            'action' => AttendanceAuditAction::LeaveSynced,
                            'old_status' => $oldStatus,
                            'new_status' => AttendanceStatus::Leave,
                            'reason' => $auditReason,
                            'ip_address' => $data->ipAddress,
                            'created_at' => $now,
                        ]);

                        $syncedSessionsCount++;
                    }
                }
            }

            return [
                'leave' => $updatedLeave,
                'syncedSessionsCount' => $syncedSessionsCount,
            ];
        });

        /** @var LeaveRequest $decidedLeave */
        $decidedLeave = $result['leave'];

        if ($decidedLeave->status === LeaveRequestStatus::Approved) {
            $this->shortageDetectionService->evaluateForSectionStudents(
                section: $decidedLeave->section,
                studentIds: [$decidedLeave->student_id],
            );
        }

        LeaveRequestDecided::dispatch($decidedLeave, $result['syncedSessionsCount']);

        return $result;
    }

    /**
     * Dispatch an Email-only submission alert to the section's assigned Teacher
     * strictly when an email is present, isolating SMTP failures from DB commits.
     */
    private function notifyAssignedTeacherOfSubmission(LeaveRequest $leave): void
    {
        $leave->loadMissing(['student', 'section.course', 'section.semester', 'section.teacher']);
        $teacher = $leave->section->teacher;

        if ($teacher === null || ! $teacher->hasNotificationEmail() || ! config('unitrack.notifications.send_email_alerts', true)) {
            return;
        }

        try {
            $teacher->notify(new LeaveRequestSubmittedNotification($leave));
        } catch (Throwable $exception) {
            Log::warning('Failed to dispatch leave submission email notification to teacher.', [
                'leave_request_id' => $leave->id,
                'teacher_id' => $teacher->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Batch-compute attendance standings for every `(section_id, student_id)` pair
     * displayed on the current review queue page without triggering N+1 queries.
     *
     * @param  LengthAwarePaginator<int, LeaveRequest> $leaves
     * @return array<string, AttendanceSummaryData>    Keyed as `"{section_id}:{student_id}"`.
     */
    private function batchComputeSummariesForPage(LengthAwarePaginator $leaves): array
    {
        $studentsBySection = [];

        foreach ($leaves->items() as $leave) {
            $studentsBySection[$leave->section_id][] = $leave->student_id;
        }

        $keyed = [];

        foreach ($studentsBySection as $sectionId => $studentIds) {
            $uniqueIds = array_values(array_unique($studentIds));
            $summaries = $this->calculationService->summarizeStudentsInSection((int) $sectionId, $uniqueIds);

            foreach ($summaries as $studentId => $summary) {
                $keyed[$sectionId . ':' . $studentId] = $summary;
            }
        }

        return $keyed;
    }
}
