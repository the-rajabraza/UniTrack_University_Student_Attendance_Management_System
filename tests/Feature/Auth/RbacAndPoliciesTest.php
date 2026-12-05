<?php

declare(strict_types=1);

use App\Enums\EnrollmentStatus;
use App\Enums\LeaveRequestStatus;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\LeaveRequest;
use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

it('dispatches /dashboard automatically to each role portal', function (): void {
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->student()->create();

    $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    $this->actingAs($teacher)->get(route('dashboard'))->assertRedirect(route('teacher.dashboard'));
    $this->actingAs($student)->get(route('dashboard'))->assertRedirect(route('student.dashboard'));
});

it('enforces strict role boundaries across admin, teacher, and student portals', function (): void {
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->student()->create();

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    $this->actingAs($admin)->get(route('teacher.dashboard'))->assertForbidden();
    $this->actingAs($admin)->get(route('student.dashboard'))->assertForbidden();

    $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk();
    $this->actingAs($teacher)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($teacher)->get(route('student.dashboard'))->assertForbidden();

    $this->actingAs($student)->get(route('student.dashboard'))->assertOk();
    $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($student)->get(route('teacher.dashboard'))->assertForbidden();
});

it('immediately logs out deactivated users via EnsureAccountIsActive middleware', function (): void {
    $student = User::factory()->student()->inactive()->create();

    $this->actingAs($student)
        ->get(route('student.dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

it('enforces RBAC gates and IDOR resource policies across sections, sessions, leaves, and users', function (): void {
    $admin = User::factory()->admin()->create();
    $teacherA = User::factory()->teacher()->create();
    $teacherB = User::factory()->teacher()->create();
    $studentEnrolled = User::factory()->student()->create();
    $studentOutsider = User::factory()->student()->create();

    $section = Section::factory()->create(['teacher_id' => $teacherA->id]);
    Enrollment::factory()->create([
        'section_id' => $section->id,
        'student_id' => $studentEnrolled->id,
        'status' => EnrollmentStatus::Active,
    ]);

    $openSession = ClassSession::factory()->create([
        'section_id' => $section->id,
        'created_by' => $teacherA->id,
        'marked_at' => now()->subHours(2),
        'is_locked' => false,
    ]);

    $expiredSession = ClassSession::factory()->expiredEditWindow()->create([
        'section_id' => $section->id,
        'created_by' => $teacherA->id,
        'is_locked' => false,
    ]);

    $pendingLeave = LeaveRequest::factory()->create([
        'student_id' => $studentEnrolled->id,
        'section_id' => $section->id,
        'status' => LeaveRequestStatus::Pending,
    ]);

    $approvedLeave = LeaveRequest::factory()->approved($teacherA)->create([
        'student_id' => $studentEnrolled->id,
        'section_id' => $section->id,
    ]);

    // Coarse Gates
    expect(Gate::forUser($admin)->allows('manage-academic-catalog'))->toBeTrue()
        ->and(Gate::forUser($teacherA)->allows('manage-academic-catalog'))->toBeFalse()
        ->and(Gate::forUser($teacherA)->allows('mark-attendance'))->toBeTrue()
        ->and(Gate::forUser($studentEnrolled)->allows('mark-attendance'))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('override-attendance'))->toBeTrue()
        ->and(Gate::forUser($teacherA)->allows('override-attendance'))->toBeFalse();

    // SectionPolicy IDOR checks
    expect(Gate::forUser($admin)->allows('view', $section))->toBeTrue()
        ->and(Gate::forUser($teacherA)->allows('view', $section))->toBeTrue()
        ->and(Gate::forUser($teacherB)->allows('view', $section))->toBeFalse()
        ->and(Gate::forUser($studentEnrolled)->allows('view', $section))->toBeTrue()
        ->and(Gate::forUser($studentOutsider)->allows('view', $section))->toBeFalse();

    // ClassSessionPolicy 24h edit window & ownership checks
    expect(Gate::forUser($teacherA)->allows('markAttendance', $openSession))->toBeTrue()
        ->and(Gate::forUser($teacherB)->allows('markAttendance', $openSession))->toBeFalse()
        ->and(Gate::forUser($teacherA)->allows('markAttendance', $expiredSession))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('markAttendance', $expiredSession))->toBeTrue();

    // LeaveRequestPolicy review & cancel ownership checks
    expect(Gate::forUser($teacherA)->allows('review', $pendingLeave))->toBeTrue()
        ->and(Gate::forUser($teacherB)->allows('review', $pendingLeave))->toBeFalse()
        ->and(Gate::forUser($teacherA)->allows('review', $approvedLeave))->toBeFalse()
        ->and(Gate::forUser($studentEnrolled)->allows('cancel', $pendingLeave))->toBeTrue()
        ->and(Gate::forUser($studentEnrolled)->allows('cancel', $approvedLeave))->toBeFalse()
        ->and(Gate::forUser($studentOutsider)->allows('cancel', $pendingLeave))->toBeFalse();

    // UserPolicy self-deactivation guard
    expect(Gate::forUser($admin)->allows('toggleStatus', $teacherA))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('toggleStatus', $admin))->toBeFalse();
});
