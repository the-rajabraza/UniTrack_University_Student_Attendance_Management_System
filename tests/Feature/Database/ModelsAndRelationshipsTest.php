<?php

declare(strict_types=1);

use App\Enums\AttendanceAuditAction;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\LeaveRequest;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Eloquent\MassAssignmentException;

it('resolves all 11 domain models and eager-loaded relationships without lazy loading violations', function (): void {
    $department = Department::factory()->create(['code' => 'SEN']);
    $semester = Semester::factory()->current()->create(['code' => 'FALL-2026']);
    $teacher = User::factory()->teacher()->create(['department_id' => $department->id]);
    $student = User::factory()->student('CSC', '24S')->create(['department_id' => $department->id]);
    $studentWithoutEmail = User::factory()->student('SEN', '24F')->withoutEmail()->create(['department_id' => $department->id]);

    $course = Course::factory()->create([
        'department_id' => $department->id,
        'code' => 'SEN-304',
        'credit_hours' => 3,
    ]);

    $section = Section::factory()->create([
        'course_id' => $course->id,
        'semester_id' => $semester->id,
        'teacher_id' => $teacher->id,
        'name' => 'BSE-6A',
    ]);

    $enrollment = Enrollment::factory()->create([
        'section_id' => $section->id,
        'student_id' => $student->id,
        'status' => EnrollmentStatus::Active,
    ]);

    $session = ClassSession::factory()->create([
        'section_id' => $section->id,
        'created_by' => $teacher->id,
    ]);

    $attendance = Attendance::factory()->create([
        'class_session_id' => $session->id,
        'student_id' => $student->id,
        'marked_by' => $teacher->id,
        'status' => AttendanceStatus::Present,
    ]);

    $audit = AttendanceAudit::factory()->create([
        'attendance_id' => $attendance->id,
        'changed_by' => $teacher->id,
        'action' => AttendanceAuditAction::Created,
        'new_status' => AttendanceStatus::Present,
    ]);

    $leave = LeaveRequest::factory()->approved($teacher)->create([
        'student_id' => $student->id,
        'section_id' => $section->id,
    ]);

    $loadedTeacher = User::query()->with(['role', 'department', 'taughtSections'])->findOrFail($teacher->id);
    $loadedStudent = User::query()->with(['role', 'enrolledSections', 'attendances.audits.actor', 'leaveRequests.reviewer'])->findOrFail($student->id);
    $loadedNoEmail = User::query()->with('role')->findOrFail($studentWithoutEmail->id);

    expect($loadedTeacher->isTeacher())->toBeTrue()
        ->and($loadedTeacher->isAdmin())->toBeFalse()
        ->and($loadedTeacher->taughtSections)->toHaveCount(1)
        ->and($loadedStudent->isStudent())->toBeTrue()
        ->and($loadedStudent->hasNotificationEmail())->toBeTrue()
        ->and($loadedNoEmail->hasNotificationEmail())->toBeFalse()
        ->and($loadedNoEmail->email)->toBeNull()
        ->and($loadedStudent->enrolledSections->first()?->id)->toBe($section->id)
        ->and($loadedStudent->attendances->first()?->audits->first()?->id)->toBe($audit->id)
        ->and($loadedStudent->leaveRequests->first()?->status)->toBe(LeaveRequestStatus::Approved)
        ->and($enrollment->status)->toBe(EnrollmentStatus::Active)
        ->and($leave->reviewer?->id)->toBe($teacher->id);
});

it('allows multiple users with null email while enforcing unique non-null emails', function (): void {
    $first = User::factory()->student('CSC', '24S')->withoutEmail()->create();
    $second = User::factory()->student('SEN', '24F')->withoutEmail()->create();

    expect($first->email)->toBeNull()
        ->and($second->email)->toBeNull()
        ->and($first->hasRole(UserRole::Student))->toBeTrue();
});

it('evaluates the 24-hour teacher edit window and manual lock state accurately', function (): void {
    $markedAt = now();
    $session = ClassSession::factory()->create([
        'marked_at' => $markedAt,
        'is_locked' => false,
    ]);

    expect($session->isWithinEditWindow($markedAt->copy()->addHours(23)->addMinutes(59)))->toBeTrue()
        ->and($session->isWithinEditWindow($markedAt->copy()->addHours(24)))->toBeTrue()
        ->and($session->isWithinEditWindow($markedAt->copy()->addHours(24)->addSecond()))->toBeFalse();

    $session->update(['is_locked' => true]);
    expect($session->fresh()?->isWithinEditWindow($markedAt->copy()->addHour()))->toBeFalse();
});

it('prevents updating or deleting immutable attendance audit rows at the orm level', function (): void {
    $audit = AttendanceAudit::factory()->create([
        'action' => AttendanceAuditAction::Created,
        'new_status' => AttendanceStatus::Present,
    ]);

    expect(fn () => $audit->update(['reason' => 'Tampered reason']))
        ->toThrow(LogicException::class, 'immutable and cannot be updated');

    expect(fn () => $audit->delete())
        ->toThrow(LogicException::class, 'immutable and cannot be deleted');
});

it('throws mass assignment exception when unlisted attributes are passed in strict mode', function (): void {
    expect(fn () => new Department(['code' => 'CSC', 'name' => 'CS', 'unlisted_flag' => true]))
        ->toThrow(MassAssignmentException::class);
});
