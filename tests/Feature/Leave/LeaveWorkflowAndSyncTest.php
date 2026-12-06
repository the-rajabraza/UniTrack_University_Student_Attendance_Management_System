<?php

declare(strict_types=1);

use App\DTOs\Leave\LeaveDecisionData;
use App\Enums\AttendanceAuditAction;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\LeaveRequestStatus;
use App\Exceptions\InvalidDomainTransitionException;
use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\LeaveRequest;
use App\Models\Section;
use App\Models\User;
use App\Notifications\LeaveRequestStatusNotification;
use App\Notifications\LeaveRequestSubmittedNotification;
use App\Services\Attendance\AttendanceCalculationService;
use App\Services\Leave\LeaveRequestService;
use Illuminate\Support\Facades\Notification;

it('submits valid student leave requests, emails teachers only when they have an email, and blocks invalid/overlapping submissions', function (): void {
    Notification::fake();

    $teacherWithEmail = User::factory()->teacher()->create(['email' => 'teacher@unitrack.edu']);
    $teacherNoEmail = User::factory()->teacher()->withoutEmail()->create();
    $student = User::factory()->student()->create(['email' => 'student@unitrack.edu']);
    $otherStudent = User::factory()->student()->create();

    $sectionA = Section::factory()->create(['teacher_id' => $teacherWithEmail->id]);
    $sectionB = Section::factory()->create(['teacher_id' => $teacherNoEmail->id]);
    $unenrolledSection = Section::factory()->create();

    Enrollment::factory()->create(['section_id' => $sectionA->id, 'student_id' => $student->id, 'status' => EnrollmentStatus::Active]);
    Enrollment::factory()->create(['section_id' => $sectionB->id, 'student_id' => $student->id, 'status' => EnrollmentStatus::Active]);

    $from = now()->addDays(2)->toDateString();
    $to = now()->addDays(4)->toDateString();

    // 1. Valid submission -> saved as pending + Email-only alert sent to Teacher with email
    $this->actingAs($student)
        ->post(route('student.leaves.store'), [
            'section_id' => $sectionA->id,
            'from_date' => $from,
            'to_date' => $to,
            'reason' => 'Scheduled hospital dental surgery with specialist documentation.',
        ])
        ->assertRedirect(route('student.leaves.index'))
        ->assertSessionHas('success');

    $leaveA = LeaveRequest::query()->where('section_id', $sectionA->id)->firstOrFail();
    expect($leaveA->status)->toBe(LeaveRequestStatus::Pending);

    Notification::assertSentToTimes($teacherWithEmail, LeaveRequestSubmittedNotification::class, 1);
    Notification::assertSentTo(
        $teacherWithEmail,
        LeaveRequestSubmittedNotification::class,
        static fn (LeaveRequestSubmittedNotification $n, array $channels): bool => $channels === ['mail'],
    );

    // 2. Valid submission for Teacher with NULL email -> succeeds cleanly with ZERO notifications
    $this->actingAs($student)
        ->post(route('student.leaves.store'), [
            'section_id' => $sectionB->id,
            'from_date' => $from,
            'to_date' => $to,
            'reason' => 'Medical recovery leave with verified clinic certificate.',
        ])
        ->assertRedirect(route('student.leaves.index'))
        ->assertSessionHasNoErrors();

    Notification::assertNothingSentTo($teacherNoEmail);

    // 3. Unenrolled section -> 422
    $this->actingAs($student)
        ->post(route('student.leaves.store'), [
            'section_id' => $unenrolledSection->id,
            'from_date' => $from,
            'to_date' => $to,
            'reason' => 'Trying to apply leave for an unenrolled section.',
        ])
        ->assertSessionHasErrors('section_id');

    // 4. Overlapping dates for same section -> 422
    $this->actingAs($student)
        ->post(route('student.leaves.store'), [
            'section_id' => $sectionA->id,
            'from_date' => now()->addDays(3)->toDateString(),
            'to_date' => now()->addDays(5)->toDateString(),
            'reason' => 'Overlapping leave dates should be rejected cleanly.',
        ])
        ->assertSessionHasErrors('from_date');

    // 5. Inverted date range, >14 day span, and short reason -> 422
    $this->actingAs($student)
        ->post(route('student.leaves.store'), [
            'section_id' => $sectionA->id,
            'from_date' => now()->addDays(10)->toDateString(),
            'to_date' => now()->addDays(9)->toDateString(),
            'reason' => 'Short',
        ])
        ->assertSessionHasErrors(['to_date', 'reason']);

    $this->actingAs($student)
        ->post(route('student.leaves.store'), [
            'section_id' => $sectionA->id,
            'from_date' => now()->addDays(10)->toDateString(),
            'to_date' => now()->addDays(30)->toDateString(),
            'reason' => 'Requesting an excessive twenty-one day leave span.',
        ])
        ->assertSessionHasErrors('to_date');

    // 6. Another student cannot cancel $leaveA (403); owner can cancel while pending
    $this->actingAs($otherStudent)
        ->patch(route('student.leaves.cancel', $leaveA))
        ->assertForbidden();

    $this->actingAs($student)
        ->patch(route('student.leaves.cancel', $leaveA))
        ->assertRedirect(route('student.leaves.index'))
        ->assertSessionHas('success');

    expect($leaveA->fresh()?->status)->toBe(LeaveRequestStatus::Cancelled);

    // 7. Cancelling an already terminal leave fails with 403
    $this->actingAs($student)
        ->patch(route('student.leaves.cancel', $leaveA))
        ->assertForbidden();
});

it('atomically syncs approved leaves into matching sessions and audit logs, recalculates standing, and enforces review RBAC', function (): void {
    Notification::fake();

    $teacherA = User::factory()->teacher()->create();
    $teacherB = User::factory()->teacher()->create();
    $studentWithEmail = User::factory()->student()->create(['email' => 'ayesha@unitrack.edu']);
    $studentNoEmail = User::factory()->student()->withoutEmail()->create();

    $section = Section::factory()->create(['teacher_id' => $teacherA->id]);
    Enrollment::factory()->create([
        'section_id' => $section->id,
        'student_id' => $studentWithEmail->id,
        'status' => EnrollmentStatus::Active,
        'last_shortage_notified_at' => now()->subHours(2),
    ]);
    Enrollment::factory()->create([
        'section_id' => $section->id,
        'student_id' => $studentNoEmail->id,
        'status' => EnrollmentStatus::Active,
    ]);

    // 4 conducted sessions: 2 Present (Oct 1, Oct 2) + 2 Absent (Oct 4, Oct 5) -> 50.00% shortage
    $dates = ['2026-10-01', '2026-10-02', '2026-10-04', '2026-10-05'];
    $sessions = [];
    foreach ($dates as $idx => $date) {
        $sess = ClassSession::factory()->create([
            'section_id' => $section->id,
            'created_by' => $teacherA->id,
            'session_date' => $date,
            'marked_at' => now()->subDays(3),
        ]);
        $sessions[] = $sess;
        $status = $idx < 2 ? AttendanceStatus::Present : AttendanceStatus::Absent;

        foreach ([$studentWithEmail, $studentNoEmail] as $st) {
            Attendance::factory()->create([
                'class_session_id' => $sess->id,
                'student_id' => $st->id,
                'marked_by' => $teacherA->id,
                'status' => $status,
            ]);
        }
    }

    $leaveForEmailStudent = LeaveRequest::factory()->create([
        'student_id' => $studentWithEmail->id,
        'section_id' => $section->id,
        'from_date' => '2026-10-04',
        'to_date' => '2026-10-05',
        'status' => LeaveRequestStatus::Pending,
    ]);

    $leaveForNoEmailStudent = LeaveRequest::factory()->create([
        'student_id' => $studentNoEmail->id,
        'section_id' => $section->id,
        'from_date' => '2026-10-04',
        'to_date' => '2026-10-05',
        'status' => LeaveRequestStatus::Pending,
    ]);

    // Teacher B cannot review Teacher A's section leave (403 Forbidden)
    $this->actingAs($teacherB)
        ->patch(route('teacher.leaves.decide', $leaveForEmailStudent), [
            'decision' => 'approved',
        ])
        ->assertForbidden();

    // Teacher A approves leave covering Oct 4 & Oct 5 -> 2 attendances become `leave`, 2 `leave_synced` audits created, % rises 50% -> 100%!
    $this->actingAs($teacherA)
        ->patch(route('teacher.leaves.decide', $leaveForEmailStudent), [
            'decision' => 'approved',
            'review_remarks' => 'Medical slip verified.',
        ])
        ->assertRedirect(route('teacher.leaves.index', ['status' => 'pending']))
        ->assertSessionHas('success');

    expect($leaveForEmailStudent->fresh()?->status)->toBe(LeaveRequestStatus::Approved)
        ->and(
            Attendance::query()
                ->whereIn('class_session_id', [$sessions[2]->id, $sessions[3]->id])
                ->where('student_id', $studentWithEmail->id)
                ->where('status', AttendanceStatus::Leave)
                ->count(),
        )->toBe(2)
        ->and(
            AttendanceAudit::query()
                ->where('action', AttendanceAuditAction::LeaveSynced)
                ->where('old_status', AttendanceStatus::Absent)
                ->where('new_status', AttendanceStatus::Leave)
                ->count(),
        )->toBe(2);

    // Recalculated attendance recovers to 100.00% AND clears shortage cooldown
    $summary = app(AttendanceCalculationService::class)->summarizeStudentSection($studentWithEmail->id, $section->id);
    $enrollment = Enrollment::query()->where('section_id', $section->id)->where('student_id', $studentWithEmail->id)->firstOrFail();

    expect($summary->percentage)->toBe(100.0)
        ->and($summary->isShortage)->toBeFalse()
        ->and($enrollment->last_shortage_notified_at)->toBeNull();

    // Email-only notification sent to studentWithEmail strictly via ['mail']
    Notification::assertSentToTimes($studentWithEmail, LeaveRequestStatusNotification::class, 1);
    Notification::assertSentTo(
        $studentWithEmail,
        LeaveRequestStatusNotification::class,
        static fn (LeaveRequestStatusNotification $n, array $channels): bool => $channels === ['mail'] && $n->syncedSessionsCount === 2,
    );

    // Rejecting requires review_remarks (422 when empty); with remarks leaves attendance untouched & skips email for NULL-email student
    $this->actingAs($teacherA)
        ->patch(route('teacher.leaves.decide', $leaveForNoEmailStudent), [
            'decision' => 'rejected',
            'review_remarks' => '',
        ])
        ->assertSessionHasErrors('review_remarks');

    $this->actingAs($teacherA)
        ->patch(route('teacher.leaves.decide', $leaveForNoEmailStudent), [
            'decision' => 'rejected',
            'review_remarks' => 'No supporting medical or official documentation attached.',
        ])
        ->assertRedirect(route('teacher.leaves.index', ['status' => 'pending']))
        ->assertSessionHas('success');

    expect($leaveForNoEmailStudent->fresh()?->status)->toBe(LeaveRequestStatus::Rejected)
        ->and(
            Attendance::query()
                ->whereIn('class_session_id', [$sessions[2]->id, $sessions[3]->id])
                ->where('student_id', $studentNoEmail->id)
                ->where('status', AttendanceStatus::Absent)
                ->count(),
        )->toBe(2);

    Notification::assertNothingSentTo($studentNoEmail);

    // Attempting to re-approve an already rejected leave fails cleanly (403 HTTP + InvalidDomainTransitionException in service)
    $this->actingAs($teacherA)
        ->patch(route('teacher.leaves.decide', $leaveForNoEmailStudent), [
            'decision' => 'approved',
        ])
        ->assertForbidden();

    expect(fn () => app(LeaveRequestService::class)->decide(
        $leaveForNoEmailStudent->fresh(),
        new LeaveDecisionData(LeaveRequestStatus::Approved, $teacherA->id, 'Retry'),
        $teacherA,
    ))->toThrow(InvalidDomainTransitionException::class);

    // Verify Student, Teacher, and Admin leave views compile & render N+1-free under strict mode
    // with clean data-* modal triggers (zero uncompiled `@js(` directives in HTML)
    $admin = User::factory()->admin()->create();
    $this->actingAs($studentWithEmail)
        ->get(route('student.leaves.index'))
        ->assertOk()
        ->assertSee('Medical slip verified.')
        ->assertDontSee('@js(', false);
    $this->actingAs($studentWithEmail)
        ->get(route('student.leaves.create'))
        ->assertOk()
        ->assertSee($section->name)
        ->assertDontSee('@js(', false);

    // Create a fresh pending leave so Teacher & Admin queues render live Approve/Reject modal buttons
    $pendingLeave = LeaveRequest::factory()->create([
        'student_id' => $studentWithEmail->id,
        'section_id' => $section->id,
        'from_date' => now()->addDays(2)->toDateString(),
        'to_date' => now()->addDays(3)->toDateString(),
        'status' => LeaveRequestStatus::Pending,
    ]);

    $this->actingAs($teacherA)
        ->get(route('teacher.leaves.index', ['status' => 'pending']))
        ->assertOk()
        ->assertSee($studentWithEmail->name)
        ->assertSee('openDecisionFromEl($el)', false)
        ->assertSee(route('teacher.leaves.decide', $pendingLeave), false)
        ->assertDontSee('@js(', false);

    $this->actingAs($admin)
        ->get(route('admin.leaves.index', ['status' => 'pending']))
        ->assertOk()
        ->assertSee($studentWithEmail->name)
        ->assertSee('openDecisionFromEl($el)', false)
        ->assertSee(route('admin.leaves.decide', $pendingLeave), false)
        ->assertDontSee('@js(', false);
});
