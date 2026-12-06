<?php

declare(strict_types=1);

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\LeaveRequestStatus;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\LeaveRequest;
use App\Models\Section;
use App\Models\User;
use App\Notifications\AttendanceShortageNotification;
use App\Notifications\LeaveRequestStatusNotification;
use App\Notifications\LeaveRequestSubmittedNotification;
use App\Services\Attendance\AttendanceCalculationService;
use App\Services\Attendance\ShortageDetectionService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

afterEach(function (): void {
    Carbon::setTestNow();
});

it('dispatches email-only shortage alerts strictly to students with emails, enforces 24h cooldown, and resets after recovery', function (): void {
    Notification::fake();

    $anchor = Carbon::parse('2026-10-20 10:00:00');
    Carbon::setTestNow($anchor);

    $teacher = User::factory()->teacher()->create();
    $section = Section::factory()->create(['teacher_id' => $teacher->id]);

    $studentWithEmail = User::factory()->student()->create(['email' => 'hamza@unitrack.edu']);
    $studentNoEmail = User::factory()->student()->withoutEmail()->create();

    $enrollmentWithEmail = Enrollment::factory()->create([
        'section_id' => $section->id,
        'student_id' => $studentWithEmail->id,
        'status' => EnrollmentStatus::Active,
    ]);
    $enrollmentNoEmail = Enrollment::factory()->create([
        'section_id' => $section->id,
        'student_id' => $studentNoEmail->id,
        'status' => EnrollmentStatus::Active,
    ]);

    // Zero-session evaluation dispatches ZERO notifications
    $zeroStats = app(ShortageDetectionService::class)->evaluateForSectionStudents(
        $section,
        [$studentWithEmail->id, $studentNoEmail->id],
    );
    expect($zeroStats['notified'])->toBe(0);
    Notification::assertNothingSent();

    // Conduct 2 prior sessions: both Present (100%)
    foreach (['2026-10-15', '2026-10-17'] as $date) {
        $sess = ClassSession::factory()->create([
            'section_id' => $section->id,
            'created_by' => $teacher->id,
            'session_date' => $date,
            'marked_at' => now()->subDays(2),
        ]);
        foreach ([$studentWithEmail, $studentNoEmail] as $st) {
            Attendance::factory()->create([
                'class_session_id' => $sess->id,
                'student_id' => $st->id,
                'marked_by' => $teacher->id,
                'status' => AttendanceStatus::Present,
            ]);
        }
    }

    // Session 3 marked via Teacher bulk route: both students Absent -> drops from 100% to 66.67% (< 75%)
    $session3 = ClassSession::factory()->create([
        'section_id' => $section->id,
        'created_by' => $teacher->id,
        'session_date' => '2026-10-20',
        'marked_at' => null,
    ]);

    $this->actingAs($teacher)
        ->post(route('teacher.sessions.attendance.store', $session3), [
            'records' => [
                ['student_id' => $studentWithEmail->id, 'status' => 'absent'],
                ['student_id' => $studentNoEmail->id, 'status' => 'absent'],
            ],
        ])
        ->assertSessionHasNoErrors();

    // Student with email receives 1 mail-only alert; student without email gets ZERO notifications & null cooldown
    Notification::assertSentToTimes($studentWithEmail, AttendanceShortageNotification::class, 1);
    Notification::assertSentTo(
        $studentWithEmail,
        AttendanceShortageNotification::class,
        static fn (AttendanceShortageNotification $n, array $channels): bool => $channels === ['mail']
            && $n->summary->percentage === 66.67
            && $n->summary->classesNeededToRecover === 1,
    );
    Notification::assertNothingSentTo($studentNoEmail);

    expect($enrollmentWithEmail->fresh()?->last_shortage_notified_at)->not->toBeNull()
        ->and($enrollmentNoEmail->fresh()?->last_shortage_notified_at)->toBeNull();

    // 10 minutes later: marking Session 4 Absent keeps both below 75% -> cooldown blocks duplicate email!
    Carbon::setTestNow($anchor->copy()->addMinutes(10));
    $session4 = ClassSession::factory()->create([
        'section_id' => $section->id,
        'created_by' => $teacher->id,
        'session_date' => '2026-10-21',
        'marked_at' => null,
    ]);

    $this->actingAs($teacher)
        ->post(route('teacher.sessions.attendance.store', $session4), [
            'records' => [
                ['student_id' => $studentWithEmail->id, 'status' => 'absent'],
                ['student_id' => $studentNoEmail->id, 'status' => 'absent'],
            ],
        ])
        ->assertSessionHasNoErrors();

    Notification::assertSentToTimes($studentWithEmail, AttendanceShortageNotification::class, 1);

    // Recovering back to >= 75% (changing Session 3 & 4 to Present -> 4/4 = 100%) clears cooldown!
    $this->actingAs($teacher)
        ->post(route('teacher.sessions.attendance.store', $session3), [
            'records' => [
                ['student_id' => $studentWithEmail->id, 'status' => 'present'],
                ['student_id' => $studentNoEmail->id, 'status' => 'present'],
            ],
            'reason' => 'Corrected attendance after lab roll call verification.',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($teacher)
        ->post(route('teacher.sessions.attendance.store', $session4), [
            'records' => [
                ['student_id' => $studentWithEmail->id, 'status' => 'present'],
                ['student_id' => $studentNoEmail->id, 'status' => 'present'],
            ],
            'reason' => 'Corrected attendance after lab roll call verification.',
        ])
        ->assertSessionHasNoErrors();

    expect($enrollmentWithEmail->fresh()?->last_shortage_notified_at)->toBeNull();

    // Dropping below 75% again later immediately sends a fresh 2nd shortage alert!
    $session5 = ClassSession::factory()->create(['section_id' => $section->id, 'created_by' => $teacher->id, 'session_date' => '2026-10-22', 'marked_at' => null]);
    $session6 = ClassSession::factory()->create(['section_id' => $section->id, 'created_by' => $teacher->id, 'session_date' => '2026-10-23', 'marked_at' => null]);

    // 4/5 = 80% (still safe), then 4/6 = 66.67% (fresh shortage!)
    foreach ([$session5, $session6] as $sess) {
        $this->actingAs($teacher)
            ->post(route('teacher.sessions.attendance.store', $sess), [
                'records' => [
                    ['student_id' => $studentWithEmail->id, 'status' => 'absent'],
                    ['student_id' => $studentNoEmail->id, 'status' => 'absent'],
                ],
            ])
            ->assertSessionHasNoErrors();
    }

    Notification::assertSentToTimes($studentWithEmail, AttendanceShortageNotification::class, 2);
});

it('renders all 3 branded email templates safely with escaped dynamic content, updates profile alert status, and enforces zero non-email notification infrastructure', function (): void {
    // Hard red-line assertions: zero database notifications table and zero /notifications routes
    expect(Schema::hasTable('notifications'))->toBeFalse()
        ->and(Route::has('notifications.index'))->toBeFalse();

    $teacher = User::factory()->teacher()->create(['name' => 'Dr. Nadia <script>alert(1)</script>', 'email' => 'nadia@unitrack.edu']);
    $student = User::factory()->student()->withoutEmail()->create(['name' => 'Tariq <img src=x onerror=alert(1)>']);
    $section = Section::factory()->create(['teacher_id' => $teacher->id]);

    // Profile shows Email Alerts Off when email is blank, then Email Alerts Active once added
    $this->actingAs($student)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Email Alerts Off — No email added');

    $this->actingAs($student)
        ->patch(route('profile.update'), [
            'name' => 'Tariq Mehmood',
            'email' => 'tariq@unitrack.edu',
            'phone' => '',
        ])
        ->assertRedirect(route('profile.edit'));

    $this->actingAs($student->fresh())
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Email Alerts Active (tariq@unitrack.edu)');

    // Clearing email turns alerts back off cleanly
    $this->actingAs($student->fresh())
        ->patch(route('profile.update'), [
            'name' => 'Tariq Mehmood',
            'email' => '',
            'phone' => '',
        ])
        ->assertRedirect(route('profile.edit'));

    expect($student->fresh()?->hasNotificationEmail())->toBeFalse();

    // Render all 3 branded HTML email templates and verify strict XSS escaping
    $summary = app(AttendanceCalculationService::class)->summarizeFromCounts(2, 0, 0, 1);
    $shortageMail = (new AttendanceShortageNotification($section, $summary))->toMail($student);
    $shortageHtml = view($shortageMail->view, $shortageMail->viewData)->render();

    expect($shortageHtml)
        ->toContain('66.67%')
        ->toContain('75.00%')
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->not->toContain('<script>alert(1)</script>');

    $leave = LeaveRequest::factory()->create([
        'student_id' => $student->id,
        'section_id' => $section->id,
        'reason' => '<b>Medical</b> reason <script>xss()</script>',
        'review_remarks' => 'Approved with <script>bad()</script> note',
        'status' => LeaveRequestStatus::Approved,
        'reviewed_by' => $teacher->id,
    ]);

    $submittedMail = (new LeaveRequestSubmittedNotification($leave))->toMail($teacher);
    $submittedHtml = view($submittedMail->view, $submittedMail->viewData)->render();
    expect($submittedHtml)
        ->toContain('&lt;script&gt;xss()&lt;/script&gt;')
        ->not->toContain('<script>xss()</script>');

    $decisionMail = (new LeaveRequestStatusNotification($leave, 2))->toMail($student);
    $decisionHtml = view($decisionMail->view, $decisionMail->viewData)->render();
    expect($decisionHtml)
        ->toContain('Approved')
        ->toContain('2 existing class sessions updated to Excused Leave')
        ->toContain('&lt;script&gt;bad()&lt;/script&gt;')
        ->not->toContain('<script>bad()</script>');
});
