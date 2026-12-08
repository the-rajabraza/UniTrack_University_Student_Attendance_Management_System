<?php

declare(strict_types=1);

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;

it('redirects guests from every protected portal route to login and enforces exhaustive cross-role 403 boundaries', function (): void {
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->student()->create();

    $adminRoutes = [
        'admin.dashboard',
        'admin.users.index',
        'admin.departments.index',
        'admin.semesters.index',
        'admin.courses.index',
        'admin.sections.index',
        'admin.audits.index',
        'admin.leaves.index',
        'admin.reports.index',
        'admin.reports.shortages',
    ];

    $teacherRoutes = [
        'teacher.dashboard',
        'teacher.sections.index',
        'teacher.leaves.index',
        'teacher.audits.index',
        'teacher.reports.index',
        'teacher.reports.shortages',
    ];

    $studentRoutes = [
        'student.dashboard',
        'student.attendance.index',
        'student.leaves.index',
    ];

    // Guests redirected to login across all protected portals
    foreach ([...$adminRoutes, ...$teacherRoutes, ...$studentRoutes, 'profile.edit'] as $routeName) {
        $this->get(route($routeName))->assertRedirect(route('login'));
    }

    // Student blocked (403) from every Admin and Teacher route
    foreach ([...$adminRoutes, ...$teacherRoutes] as $routeName) {
        $this->actingAs($student)->get(route($routeName))->assertForbidden();
    }

    // Teacher blocked (403) from every Admin and Student route
    foreach ([...$adminRoutes, ...$studentRoutes] as $routeName) {
        $this->actingAs($teacher)->get(route($routeName))->assertForbidden();
    }

    // Admin blocked (403) from Teacher-only and Student-only portals
    foreach ([...$teacherRoutes, ...$studentRoutes] as $routeName) {
        $this->actingAs($admin)->get(route($routeName))->assertForbidden();
    }
});

it('rate limits leave submissions (10/hr) and report exports (15/min) with HTTP 429', function (): void {
    $student = User::factory()->student()->create();
    $section = Section::factory()->create();
    Enrollment::factory()->create([
        'section_id' => $section->id,
        'student_id' => $student->id,
        'status' => EnrollmentStatus::Active,
    ]);

    // 10 invalid leave attempts exhaust the 10/hour leave-submit limiter cleanly; 11th returns 429
    for ($attempt = 1; $attempt <= 10; $attempt++) {
        $this->actingAs($student)
            ->post(route('student.leaves.store'), ['reason' => 'short'])
            ->assertSessionHasErrors();
    }

    $this->actingAs($student)
        ->post(route('student.leaves.store'), ['reason' => 'short'])
        ->assertStatus(429);

    // 15 CSV exports succeed; 16th within the same minute returns 429
    $admin = User::factory()->admin()->create();
    for ($export = 1; $export <= 15; $export++) {
        $this->actingAs($admin)
            ->get(route('admin.reports.export.csv'))
            ->assertOk();
    }

    $this->actingAs($admin)
        ->get(route('admin.reports.export.csv'))
        ->assertStatus(429);
});

it('strips HTML/script tags during input sanitization and renders custom dark 419, 429, and 500 error views cleanly', function (): void {
    $semester = Semester::factory()->create([
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
    ]);
    $teacher = User::factory()->teacher()->create();
    $section = Section::factory()->create([
        'semester_id' => $semester->id,
        'teacher_id' => $teacher->id,
    ]);

    $this->actingAs($teacher)
        ->post(route('teacher.sections.sessions.store', $section), [
            'session_date' => '2026-10-15',
            'start_time' => '09:00',
            'end_time' => '10:30',
            'topic' => '<script>alert("xss")</script><b>Clean Topic</b>',
            'save_mode' => 'schedule_only',
        ])
        ->assertRedirect(route('teacher.sections.show', $section));

    $this->actingAs($teacher)
        ->get(route('teacher.sections.show', $section))
        ->assertOk()
        ->assertSee('Clean Topic')
        ->assertDontSee('<script>', false);

    // Verify custom dark 419, 429, and DB-free 500 error pages compile & render cleanly
    foreach (['errors.419' => '419', 'errors.429' => '429', 'errors.500' => '500'] as $viewName => $code) {
        $html = view($viewName)->render();
        expect($html)
            ->toContain('HTTP ' . $code)
            ->toContain('UniTrack')
            ->not->toContain('SQLSTATE')
            ->not->toContain('vendor/');
    }
});
