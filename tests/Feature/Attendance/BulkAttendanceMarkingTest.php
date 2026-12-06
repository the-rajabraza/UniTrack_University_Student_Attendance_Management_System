<?php

declare(strict_types=1);

use App\Enums\AttendanceAuditAction;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\LeaveRequestStatus;
use App\Events\AttendanceRecorded;
use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\LeaveRequest;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Facades\Event;

it('marks a 20-student section atomically, writes 20 created audits, anchors marked_at, and pre-fills approved leaves', function (): void {
    Event::fake([AttendanceRecorded::class]);

    $semester = Semester::factory()->create([
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
    ]);
    $teacher = User::factory()->teacher()->create();
    $section = Section::factory()->create([
        'semester_id' => $semester->id,
        'teacher_id' => $teacher->id,
        'capacity' => 30,
    ]);

    $students = User::factory()->student()->count(20)->create();
    foreach ($students as $student) {
        Enrollment::factory()->create([
            'section_id' => $section->id,
            'student_id' => $student->id,
            'status' => EnrollmentStatus::Active,
        ]);
    }

    // Student #0 has an approved leave covering 2026-10-15
    $leaveStudent = $students->first();
    LeaveRequest::factory()->create([
        'student_id' => $leaveStudent->id,
        'section_id' => $section->id,
        'from_date' => '2026-10-14',
        'to_date' => '2026-10-16',
        'status' => LeaveRequestStatus::Approved,
        'reviewed_by' => $teacher->id,
        'reviewed_at' => now(),
    ]);

    $session = ClassSession::factory()->create([
        'section_id' => $section->id,
        'created_by' => $teacher->id,
        'session_date' => '2026-10-15',
        'marked_at' => null,
        'is_locked' => false,
    ]);

    // Marking sheet renders and highlights the approved leave badge
    $this->actingAs($teacher)
        ->get(route('teacher.sessions.attendance.edit', $session))
        ->assertOk()
        ->assertSee('Approved Leave');

    $recordsPayload = [];
    foreach ($students as $index => $student) {
        $status = match (true) {
            $student->id === $leaveStudent->id => AttendanceStatus::Leave->value,
            $index < 17 => AttendanceStatus::Present->value,
            $index === 17 => AttendanceStatus::Late->value,
            default => AttendanceStatus::Absent->value,
        };

        $recordsPayload[] = [
            'student_id' => $student->id,
            'status' => $status,
            'remarks' => $index === 17 ? 'Arrived 8 minutes late' : '',
        ];
    }

    $this->actingAs($teacher)
        ->post(route('teacher.sessions.attendance.store', $session), [
            'records' => $recordsPayload,
        ])
        ->assertRedirect(route('teacher.sections.show', $section))
        ->assertSessionHasNoErrors();

    $session->refresh();
    expect($session->marked_at)->not->toBeNull()
        ->and(Attendance::query()->where('class_session_id', $session->id)->count())->toBe(20)
        ->and(AttendanceAudit::query()->where('action', AttendanceAuditAction::Created)->count())->toBe(20);

    Event::assertDispatched(AttendanceRecorded::class, static function (AttendanceRecorded $event) use ($session): bool {
        return $event->session->id === $session->id
            && count($event->affectedStudentIds) === 20
            && $event->isInitialMarking === true
            && $event->isAdminOverride === false;
    });
});

it('rejects unenrolled or dropped student IDs and logs updated audits only for changed students on 24h re-edit', function (): void {
    $teacher = User::factory()->teacher()->create();
    $section = Section::factory()->create(['teacher_id' => $teacher->id, 'capacity' => 20]);
    $students = User::factory()->student()->count(5)->create();

    foreach ($students as $student) {
        Enrollment::factory()->create([
            'section_id' => $section->id,
            'student_id' => $student->id,
            'status' => EnrollmentStatus::Active,
        ]);
    }

    $outsider = User::factory()->student()->create();
    $droppedStudent = User::factory()->student()->create();
    Enrollment::factory()->create([
        'section_id' => $section->id,
        'student_id' => $droppedStudent->id,
        'status' => EnrollmentStatus::Dropped,
    ]);

    $session = ClassSession::factory()->create([
        'section_id' => $section->id,
        'created_by' => $teacher->id,
        'marked_at' => null,
    ]);

    // Submitting an unenrolled outsider or dropped student fails validation with 422
    foreach ([$outsider, $droppedStudent] as $invalidStudent) {
        $spoofedRecords = $students->map(fn (User $s) => [
            'student_id' => $s->id,
            'status' => AttendanceStatus::Present->value,
        ])->all();
        $spoofedRecords[0]['student_id'] = $invalidStudent->id;

        $this->actingAs($teacher)
            ->post(route('teacher.sessions.attendance.store', $session), [
                'records' => $spoofedRecords,
            ])
            ->assertSessionHasErrors('records.0.student_id');
    }

    // Initial valid marking of all 5 active students
    $initialRecords = $students->map(fn (User $s) => [
        'student_id' => $s->id,
        'status' => AttendanceStatus::Present->value,
    ])->all();

    $this->actingAs($teacher)
        ->post(route('teacher.sessions.attendance.store', $session), [
            'records' => $initialRecords,
        ])
        ->assertSessionHasNoErrors();

    $initialMarkedAt = $session->fresh()?->marked_at?->toDateTimeString();
    expect(AttendanceAudit::query()->count())->toBe(5);

    // Re-editing without a mandatory reason fails with 422
    $updatedRecords = $initialRecords;
    $updatedRecords[0]['status'] = AttendanceStatus::Absent->value;
    $updatedRecords[1]['status'] = AttendanceStatus::Late->value;

    $this->actingAs($teacher)
        ->post(route('teacher.sessions.attendance.store', $session), [
            'records' => $updatedRecords,
        ])
        ->assertSessionHasErrors('reason');

    // Re-editing 2 students within 24h with a reason writes ONLY 2 `updated` audit rows
    $this->actingAs($teacher)
        ->post(route('teacher.sessions.attendance.store', $session), [
            'records' => $updatedRecords,
            'reason' => 'Corrected late arrival and absence from lab sign-in sheet.',
        ])
        ->assertRedirect(route('teacher.sections.show', $section))
        ->assertSessionHasNoErrors();

    expect(AttendanceAudit::query()->count())->toBe(7)
        ->and(AttendanceAudit::query()->where('action', AttendanceAuditAction::Updated)->count())->toBe(2)
        ->and($session->fresh()?->marked_at?->toDateTimeString())->toBe($initialMarkedAt);

    $firstUpdatedAudit = AttendanceAudit::query()
        ->where('action', AttendanceAuditAction::Updated)
        ->orderBy('id')
        ->firstOrFail();

    expect($firstUpdatedAudit->old_status)->toBe(AttendanceStatus::Present)
        ->and($firstUpdatedAudit->new_status)->toBe(AttendanceStatus::Absent)
        ->and($firstUpdatedAudit->reason)->toBe('Corrected late arrival and absence from lab sign-in sheet.');
});
