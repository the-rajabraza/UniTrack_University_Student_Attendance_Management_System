<?php

declare(strict_types=1);

use App\DTOs\Attendance\AttendanceRecordInput;
use App\DTOs\Attendance\BulkAttendanceData;
use App\Enums\AttendanceAuditAction;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Exceptions\AttendanceEditWindowExpiredException;
use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\User;
use App\Services\Attendance\AttendanceMarkingService;
use Carbon\Carbon;

afterEach(function (): void {
    Carbon::setTestNow();
});

it('enforces the 24-hour teacher edit window, manual session locks, and audited admin overrides', function (): void {
    $anchor = Carbon::parse('2026-10-15 10:00:00');
    Carbon::setTestNow($anchor);

    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->teacher()->create();
    $section = Section::factory()->create(['teacher_id' => $teacher->id]);
    $students = User::factory()->student()->count(2)->create();

    foreach ($students as $student) {
        Enrollment::factory()->create([
            'section_id' => $section->id,
            'student_id' => $student->id,
            'status' => EnrollmentStatus::Active,
        ]);
    }

    $session = ClassSession::factory()->create([
        'section_id' => $section->id,
        'created_by' => $teacher->id,
        'session_date' => '2026-10-15',
        'marked_at' => null,
        'is_locked' => false,
    ]);

    // Initial marking at T = 00h 00m
    $this->actingAs($teacher)
        ->post(route('teacher.sessions.attendance.store', $session), [
            'records' => [
                ['student_id' => $students[0]->id, 'status' => 'present'],
                ['student_id' => $students[1]->id, 'status' => 'present'],
            ],
        ])
        ->assertSessionHasNoErrors();

    // Teacher editing at T = 23h 59m succeeds and logs `updated`
    Carbon::setTestNow($anchor->copy()->addHours(23)->addMinutes(59));

    $this->actingAs($teacher)
        ->post(route('teacher.sessions.attendance.store', $session), [
            'records' => [
                ['student_id' => $students[0]->id, 'status' => 'late'],
                ['student_id' => $students[1]->id, 'status' => 'present'],
            ],
            'reason' => 'Updated within 24h teacher edit window.',
        ])
        ->assertRedirect(route('teacher.sections.show', $section))
        ->assertSessionHasNoErrors();

    expect(
        Attendance::query()->where('class_session_id', $session->id)->where('student_id', $students[0]->id)->value('status'),
    )->toBe(AttendanceStatus::Late);

    // Teacher editing at T = 24h 01m is rejected (403 HTTP + DomainException in Service) and DB stays unchanged
    Carbon::setTestNow($anchor->copy()->addHours(24)->addMinutes(1));

    $this->actingAs($teacher)
        ->post(route('teacher.sessions.attendance.store', $session), [
            'records' => [
                ['student_id' => $students[0]->id, 'status' => 'absent'],
                ['student_id' => $students[1]->id, 'status' => 'absent'],
            ],
            'reason' => 'Attempted late teacher edit after window closed.',
        ])
        ->assertForbidden();

    expect(fn () => app(AttendanceMarkingService::class)->markSessionAttendance(
        session: $session->fresh(),
        data: new BulkAttendanceData(
            sessionId: $session->id,
            records: [
                new AttendanceRecordInput($students[0]->id, AttendanceStatus::Absent),
                new AttendanceRecordInput($students[1]->id, AttendanceStatus::Absent),
            ],
            reason: 'Direct service call past 24h window',
        ),
        actor: $teacher,
    ))->toThrow(AttendanceEditWindowExpiredException::class);

    expect(
        Attendance::query()->where('class_session_id', $session->id)->where('student_id', $students[0]->id)->value('status'),
    )->toBe(AttendanceStatus::Late);

    // Admin overriding at T = 72h without reason fails with 422; with reason succeeds and logs `admin_override`
    Carbon::setTestNow($anchor->copy()->addHours(72));

    $this->actingAs($admin)
        ->post(route('admin.sessions.attendance.store', $session), [
            'records' => [
                ['student_id' => $students[0]->id, 'status' => 'leave'],
                ['student_id' => $students[1]->id, 'status' => 'present'],
            ],
            'reason' => '',
        ])
        ->assertSessionHasErrors('reason');

    $this->actingAs($admin)
        ->post(route('admin.sessions.attendance.store', $session), [
            'records' => [
                ['student_id' => $students[0]->id, 'status' => 'leave'],
                ['student_id' => $students[1]->id, 'status' => 'present'],
            ],
            'reason' => 'Dean medical appeal approved post-24h window.',
        ])
        ->assertRedirect(route('admin.sections.show', $section))
        ->assertSessionHasNoErrors();

    $overrideAudit = AttendanceAudit::query()
        ->where('action', AttendanceAuditAction::AdminOverride)
        ->firstOrFail();

    expect($overrideAudit->old_status)->toBe(AttendanceStatus::Late)
        ->and($overrideAudit->new_status)->toBe(AttendanceStatus::Leave)
        ->and($overrideAudit->changed_by)->toBe($admin->id)
        ->and($overrideAudit->reason)->toBe('Dean medical appeal approved post-24h window.');

    // Locking a fresh session immediately blocks Teacher marking with 403
    Carbon::setTestNow($anchor);
    $freshSession = ClassSession::factory()->create([
        'section_id' => $section->id,
        'created_by' => $teacher->id,
        'session_date' => '2026-10-16',
        'marked_at' => null,
        'is_locked' => false,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.sessions.toggle-lock', $freshSession))
        ->assertRedirect();

    expect($freshSession->fresh()?->is_locked)->toBeTrue();

    $this->actingAs($teacher)
        ->post(route('teacher.sessions.attendance.store', $freshSession), [
            'records' => [
                ['student_id' => $students[0]->id, 'status' => 'present'],
                ['student_id' => $students[1]->id, 'status' => 'present'],
            ],
        ])
        ->assertForbidden();
});

it('scopes audit history by role and enforces strict IDOR boundaries on student personal attendance views', function (): void {
    $admin = User::factory()->admin()->create();
    $teacherA = User::factory()->teacher()->create();
    $teacherB = User::factory()->teacher()->create();
    $studentA = User::factory()->student()->create(['name' => 'Ayesha Siddiqui']);
    $studentB = User::factory()->student()->create(['name' => 'Bilal Farooq']);

    $sectionA = Section::factory()->create(['teacher_id' => $teacherA->id, 'name' => 'SEC-ALPHA']);
    $sectionB = Section::factory()->create(['teacher_id' => $teacherB->id, 'name' => 'SEC-BETA']);

    Enrollment::factory()->create(['section_id' => $sectionA->id, 'student_id' => $studentA->id, 'status' => EnrollmentStatus::Active]);
    Enrollment::factory()->create(['section_id' => $sectionB->id, 'student_id' => $studentB->id, 'status' => EnrollmentStatus::Active]);

    // Section A: 4 marked sessions for Student A (2 Present, 2 Absent -> 50.00% shortage, needs 4 classes)
    foreach (['2026-10-01', '2026-10-02', '2026-10-03', '2026-10-04'] as $idx => $date) {
        $sess = ClassSession::factory()->create([
            'section_id' => $sectionA->id,
            'created_by' => $teacherA->id,
            'session_date' => $date,
            'marked_at' => now(),
        ]);
        $status = $idx < 2 ? AttendanceStatus::Present : AttendanceStatus::Absent;
        $att = Attendance::factory()->create([
            'class_session_id' => $sess->id,
            'student_id' => $studentA->id,
            'marked_by' => $teacherA->id,
            'status' => $status,
        ]);
        AttendanceAudit::factory()->create([
            'attendance_id' => $att->id,
            'changed_by' => $teacherA->id,
            'action' => AttendanceAuditAction::Created,
            'old_status' => null,
            'new_status' => $status,
            'reason' => 'ALPHA-AUDIT-MARKER',
        ]);
    }

    // Section B: 1 marked session for Student B
    $sessB = ClassSession::factory()->create([
        'section_id' => $sectionB->id,
        'created_by' => $teacherB->id,
        'session_date' => '2026-10-05',
        'marked_at' => now(),
    ]);
    $attB = Attendance::factory()->create([
        'class_session_id' => $sessB->id,
        'student_id' => $studentB->id,
        'marked_by' => $teacherB->id,
        'status' => AttendanceStatus::Present,
    ]);
    AttendanceAudit::factory()->create([
        'attendance_id' => $attB->id,
        'changed_by' => $teacherB->id,
        'action' => AttendanceAuditAction::Created,
        'old_status' => null,
        'new_status' => AttendanceStatus::Present,
        'reason' => 'BETA-SECRET-MARKER',
    ]);

    // Admin sees both sections' audits
    $this->actingAs($admin)
        ->get(route('admin.audits.index'))
        ->assertOk()
        ->assertSee('ALPHA-AUDIT-MARKER')
        ->assertSee('BETA-SECRET-MARKER');

    // Teacher A sees ONLY Section A audits and cannot leak Section B even via forged `section_id` filter
    $this->actingAs($teacherA)
        ->get(route('teacher.audits.index', ['section_id' => $sectionB->id]))
        ->assertOk()
        ->assertSee('ALPHA-AUDIT-MARKER')
        ->assertDontSee('BETA-SECRET-MARKER');

    // Student A views own attendance standing (50.00%, recovery hint = 4 classes) and lecture history
    $this->actingAs($studentA)
        ->get(route('student.attendance.index'))
        ->assertOk()
        ->assertSee('50.00%')
        ->assertSee($sectionA->course->title)
        ->assertDontSee($sectionB->course->title);

    $this->actingAs($studentA)
        ->get(route('student.attendance.show', $sectionA))
        ->assertOk()
        ->assertSee('50.00%');

    // Student A attempting to view Student B's section receives 403 Forbidden (IDOR blocked)
    $this->actingAs($studentA)
        ->get(route('student.attendance.show', $sectionB))
        ->assertForbidden();
});
