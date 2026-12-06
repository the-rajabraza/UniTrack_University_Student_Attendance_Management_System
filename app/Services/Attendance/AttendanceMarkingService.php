<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\DTOs\Attendance\BulkAttendanceData;
use App\Enums\AttendanceAuditAction;
use App\Enums\AttendanceStatus;
use App\Events\AttendanceRecorded;
use App\Exceptions\AttendanceEditWindowExpiredException;
use App\Exceptions\InvalidDomainTransitionException;
use App\Models\AttendanceAudit;
use App\Models\ClassSession;
use App\Models\User;
use App\Repositories\Contracts\AttendanceAuditRepositoryInterface;
use App\Repositories\Contracts\AttendanceRepositoryInterface;
use App\Repositories\Contracts\ClassSessionRepositoryInterface;
use App\Repositories\Contracts\EnrollmentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Core transactional service for bulk section attendance marking, 24-hour teacher
 * edit-window enforcement, Administrator overrides, and immutable audit logging.
 */
final readonly class AttendanceMarkingService
{
    public function __construct(
        private ClassSessionRepositoryInterface $classSessionRepository,
        private EnrollmentRepositoryInterface $enrollmentRepository,
        private AttendanceRepositoryInterface $attendanceRepository,
        private AttendanceAuditRepositoryInterface $auditRepository,
    ) {}

    /**
     * Assemble the complete roster, pre-selected statuses (including approved leaves),
     * edit-window metadata, and recent session audits for the marking/override screen.
     *
     * @return array{
     *     session: ClassSession,
     *     rosterRows: list<array{
     *         student_id: int,
     *         name: string,
     *         roll_number: string,
     *         department_code: string,
     *         status: string,
     *         remarks: string,
     *         has_approved_leave: bool,
     *         leave_note: string|null
     *     }>,
     *     isMarked: bool,
     *     isEditableByTeacher: bool,
     *     recentAudits: Collection<int, AttendanceAudit>
     * }
     */
    public function getMarkingSheetPayload(ClassSession $session): array
    {
        $loadedSession = $this->classSessionRepository->loadContext($session);
        $activeRoster = $this->enrollmentRepository->getActiveRosterForSection($loadedSession->section_id);
        $existingByStudent = $this->attendanceRepository->getKeyedByStudentForSession($loadedSession->id);
        $approvedLeaves = $this->classSessionRepository->getApprovedLeavesForSessionDate(
            $loadedSession->section_id,
            $loadedSession->session_date->toDateString(),
        );

        $rosterRows = [];

        foreach ($activeRoster as $enrollment) {
            $student = $enrollment->student;
            $existing = $existingByStudent->get($student->id);
            $approvedLeave = $approvedLeaves->get($student->id);

            $initialStatus = match (true) {
                $existing !== null => $existing->status->value,
                $approvedLeave !== null => AttendanceStatus::Leave->value,
                default => '',
            };

            $initialRemarks = match (true) {
                $existing !== null => (string) ($existing->remarks ?? ''),
                $approvedLeave !== null => sprintf(
                    'Approved leave (%s to %s)',
                    $approvedLeave->from_date->format('M j'),
                    $approvedLeave->to_date->format('M j'),
                ),
                default => '',
            };

            $rosterRows[] = [
                'student_id' => $student->id,
                'name' => $student->name,
                'roll_number' => (string) $student->roll_number,
                'department_code' => (string) ($student->department?->code ?? ''),
                'status' => $initialStatus,
                'remarks' => $initialRemarks,
                'has_approved_leave' => $approvedLeave !== null,
                'leave_note' => $approvedLeave !== null
                    ? sprintf('Approved Leave (%s – %s)', $approvedLeave->from_date->format('M j'), $approvedLeave->to_date->format('M j'))
                    : null,
            ];
        }

        return [
            'session' => $loadedSession,
            'rosterRows' => $rosterRows,
            'isMarked' => $loadedSession->marked_at !== null,
            'isEditableByTeacher' => $loadedSession->isWithinEditWindow(),
            'recentAudits' => $this->auditRepository->getRecentForSession($loadedSession->id, 30),
        ];
    }

    /**
     * Atomically persist a full section attendance sheet, anchor `marked_at` on initial
     * submission, append immutable `attendance_audits` entries, and dispatch `AttendanceRecorded`.
     *
     * @return array{created: int, updated: int, unchanged: int}
     */
    public function markSessionAttendance(
        ClassSession $session,
        BulkAttendanceData $data,
        User $actor,
        bool $forceAdminOverride = false,
    ): array {
        $session->loadMissing('section');

        if (! $actor->isAdmin()) {
            if (! $actor->isTeacher() || $session->section->teacher_id !== $actor->id) {
                throw new InvalidDomainTransitionException('Only the assigned section instructor or an Administrator may record attendance.');
            }

            if ($session->is_locked) {
                throw AttendanceEditWindowExpiredException::sessionLocked($session->id);
            }

            if (! $session->isWithinEditWindow()) {
                $windowHours = (int) config('unitrack.teacher_edit_window_hours', 24);
                throw AttendanceEditWindowExpiredException::forSession($session->id, $windowHours);
            }
        }

        $isInitialMarking = $session->marked_at === null;
        $isAdminOverride = $forceAdminOverride
            || ($actor->isAdmin() && (! $isInitialMarking || $session->is_locked || ! $session->isWithinEditWindow()));

        $trimmedReason = $data->reason !== null ? trim($data->reason) : null;
        $normalizedReason = ($trimmedReason !== null && $trimmedReason !== '') ? $trimmedReason : null;

        if ((! $isInitialMarking || $isAdminOverride) && ($normalizedReason === null || mb_strlen($normalizedReason) < 5)) {
            throw new InvalidDomainTransitionException(
                'A descriptive audit reason of at least 5 characters is required when editing recorded attendance or performing an Administrator override.',
            );
        }

        $activeStudentIds = array_flip($this->enrollmentRepository->getActiveStudentIdsForSection($session->section_id));
        if ($activeStudentIds === []) {
            throw new InvalidDomainTransitionException('Cannot record attendance for a section with zero active enrolled students.');
        }

        foreach ($data->records as $recordInput) {
            if (! isset($activeStudentIds[$recordInput->studentId])) {
                throw new InvalidDomainTransitionException(
                    sprintf('Student #%d is not actively enrolled in section %s.', $recordInput->studentId, $session->section->name),
                );
            }
        }

        $result = DB::transaction(function () use (
            $session,
            $data,
            $actor,
            $isInitialMarking,
            $isAdminOverride,
            $normalizedReason,
        ): array {
            $existingByStudent = $this->attendanceRepository->getKeyedByStudentForSession($session->id);
            $now = now();
            $auditRows = [];
            $affectedStudentIds = [];
            $createdCount = 0;
            $updatedCount = 0;
            $unchangedCount = 0;

            foreach ($data->records as $recordInput) {
                $existing = $existingByStudent->get($recordInput->studentId);

                if ($existing === null) {
                    $attendance = $this->attendanceRepository->create([
                        'class_session_id' => $session->id,
                        'student_id' => $recordInput->studentId,
                        'marked_by' => $actor->id,
                        'status' => $recordInput->status,
                        'remarks' => $recordInput->remarks,
                        'marked_at' => $now,
                    ]);

                    $action = $isAdminOverride
                        ? AttendanceAuditAction::AdminOverride
                        : AttendanceAuditAction::Created;

                    $auditRows[] = [
                        'attendance_id' => $attendance->id,
                        'changed_by' => $actor->id,
                        'action' => $action->value,
                        'old_status' => null,
                        'new_status' => $recordInput->status->value,
                        'reason' => $normalizedReason,
                        'ip_address' => $data->ipAddress,
                        'created_at' => $now->toDateTimeString(),
                    ];

                    $affectedStudentIds[] = $recordInput->studentId;
                    $createdCount++;

                    continue;
                }

                $statusChanged = $existing->status !== $recordInput->status;
                $remarksChanged = ((string) ($existing->remarks ?? '')) !== ((string) ($recordInput->remarks ?? ''));

                if ($statusChanged) {
                    $oldStatus = $existing->status;

                    $this->attendanceRepository->update($existing, [
                        'status' => $recordInput->status,
                        'remarks' => $recordInput->remarks,
                        'marked_by' => $actor->id,
                        'marked_at' => $now,
                    ]);

                    $action = $actor->isAdmin()
                        ? AttendanceAuditAction::AdminOverride
                        : AttendanceAuditAction::Updated;

                    $auditRows[] = [
                        'attendance_id' => $existing->id,
                        'changed_by' => $actor->id,
                        'action' => $action->value,
                        'old_status' => $oldStatus->value,
                        'new_status' => $recordInput->status->value,
                        'reason' => $normalizedReason,
                        'ip_address' => $data->ipAddress,
                        'created_at' => $now->toDateTimeString(),
                    ];

                    $affectedStudentIds[] = $recordInput->studentId;
                    $updatedCount++;
                } elseif ($remarksChanged) {
                    $this->attendanceRepository->update($existing, [
                        'remarks' => $recordInput->remarks,
                        'marked_by' => $actor->id,
                        'marked_at' => $now,
                    ]);
                    $unchangedCount++;
                } else {
                    $unchangedCount++;
                }
            }

            if ($auditRows !== []) {
                $this->auditRepository->recordMany($auditRows);
            }

            if ($isInitialMarking && ($createdCount > 0 || $updatedCount > 0)) {
                $this->classSessionRepository->setInitialMarkedAt($session, $now);
            }

            return [
                'created' => $createdCount,
                'updated' => $updatedCount,
                'unchanged' => $unchangedCount,
                'affected_student_ids' => array_values(array_unique($affectedStudentIds)),
            ];
        });

        if ($result['affected_student_ids'] !== []) {
            AttendanceRecorded::dispatch(
                $session->refresh(),
                $actor,
                $result['affected_student_ids'],
                $isInitialMarking,
                $isAdminOverride,
            );
        }

        return [
            'created' => $result['created'],
            'updated' => $result['updated'],
            'unchanged' => $result['unchanged'],
        ];
    }
}
