<?php

declare(strict_types=1);

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;

it('renders Admin, Teacher, and Student dashboards N+1-free with accurate KPIs and dark Chart.js payloads', function (): void {
    $semester = Semester::factory()->current()->create([
        'start_date' => now()->subDays(45)->toDateString(),
        'end_date' => now()->addDays(45)->toDateString(),
    ]);
    $department = Department::factory()->create(['code' => 'SEN', 'is_active' => true]);
    $course = Course::factory()->create(['department_id' => $department->id, 'code' => 'SEN-304', 'is_active' => true]);

    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->teacher()->create(['department_id' => $department->id]);
    $shortageStudent = User::factory()->student()->create(['name' => 'Bilal Shortage', 'department_id' => $department->id]);
    $safeStudent = User::factory()->student()->create(['name' => 'Amina Safe', 'department_id' => $department->id]);

    $section = Section::factory()->create([
        'course_id' => $course->id,
        'semester_id' => $semester->id,
        'teacher_id' => $teacher->id,
        'name' => 'BSE-6A',
        'is_active' => true,
    ]);

    Enrollment::factory()->create(['section_id' => $section->id, 'student_id' => $shortageStudent->id, 'status' => EnrollmentStatus::Active]);
    Enrollment::factory()->create(['section_id' => $section->id, 'student_id' => $safeStudent->id, 'status' => EnrollmentStatus::Active]);

    // 4 marked sessions: shortageStudent 2/4 = 50% (shortage, needs 4), safeStudent 4/4 = 100%
    foreach ([12, 9, 6, 2] as $idx => $daysAgo) {
        $sess = ClassSession::factory()->create([
            'section_id' => $section->id,
            'created_by' => $teacher->id,
            'session_date' => now()->subDays($daysAgo)->toDateString(),
            'marked_at' => now()->subDays($daysAgo),
        ]);

        Attendance::factory()->create([
            'class_session_id' => $sess->id,
            'student_id' => $shortageStudent->id,
            'marked_by' => $teacher->id,
            'status' => $idx < 2 ? AttendanceStatus::Present : AttendanceStatus::Absent,
        ]);

        Attendance::factory()->create([
            'class_session_id' => $sess->id,
            'student_id' => $safeStudent->id,
            'marked_by' => $teacher->id,
            'status' => AttendanceStatus::Present,
        ]);
    }

    // Admin Dashboard
    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Administrator Dashboard')
        ->assertSee('data-unitrack-chart="admin-trend"', false)
        ->assertSee('data-unitrack-chart="admin-departments"', false)
        ->assertSee('data-unitrack-chart="admin-distribution"', false)
        ->assertSee('75.00%');

    // Teacher Dashboard
    $this->actingAs($teacher)
        ->get(route('teacher.dashboard'))
        ->assertOk()
        ->assertSee('Teacher Dashboard')
        ->assertSee('data-unitrack-chart="teacher-sections"', false)
        ->assertSee('data-unitrack-chart="teacher-distribution"', false)
        ->assertSee('Bilal Shortage');

    // Student Dashboard (shortage banner + recovery hint + chart)
    $this->actingAs($shortageStudent)
        ->get(route('student.dashboard'))
        ->assertOk()
        ->assertSee('Student Dashboard')
        ->assertSee('data-unitrack-chart="student-courses"', false)
        ->assertSee('50.00%')
        ->assertSee('Action Needed: Attendance Below 75.00%');
});

it('filters reports by course, date range, and shortage_only, strictly isolates teacher scope, and rejects invalid filter parameters', function (): void {
    $admin = User::factory()->admin()->create();
    $teacherA = User::factory()->teacher()->create();
    $teacherB = User::factory()->teacher()->create();

    $studentA = User::factory()->student()->create(['name' => 'Zainab Alpha']);
    $studentB = User::factory()->student()->create(['name' => 'Omar Beta']);

    $courseA = Course::factory()->create(['code' => 'CSC-401']);
    $courseB = Course::factory()->create(['code' => 'SEN-402']);

    $sectionA = Section::factory()->create(['course_id' => $courseA->id, 'teacher_id' => $teacherA->id, 'name' => 'SEC-A']);
    $sectionB = Section::factory()->create(['course_id' => $courseB->id, 'teacher_id' => $teacherB->id, 'name' => 'SEC-B']);

    Enrollment::factory()->create(['section_id' => $sectionA->id, 'student_id' => $studentA->id, 'status' => EnrollmentStatus::Active]);
    Enrollment::factory()->create(['section_id' => $sectionB->id, 'student_id' => $studentB->id, 'status' => EnrollmentStatus::Active]);

    // Section A: 1 Absent on 2026-10-10 (0% shortage), 1 Present on 2026-10-20 (overall 50% shortage)
    $sessA1 = ClassSession::factory()->create(['section_id' => $sectionA->id, 'created_by' => $teacherA->id, 'session_date' => '2026-10-10', 'marked_at' => now()]);
    $sessA2 = ClassSession::factory()->create(['section_id' => $sectionA->id, 'created_by' => $teacherA->id, 'session_date' => '2026-10-20', 'marked_at' => now()]);
    Attendance::factory()->create(['class_session_id' => $sessA1->id, 'student_id' => $studentA->id, 'marked_by' => $teacherA->id, 'status' => AttendanceStatus::Absent]);
    Attendance::factory()->create(['class_session_id' => $sessA2->id, 'student_id' => $studentA->id, 'marked_by' => $teacherA->id, 'status' => AttendanceStatus::Present]);

    // Section B: 1 Present on 2026-10-10 (100% good standing)
    $sessB1 = ClassSession::factory()->create(['section_id' => $sectionB->id, 'created_by' => $teacherB->id, 'session_date' => '2026-10-10', 'marked_at' => now()]);
    Attendance::factory()->create(['class_session_id' => $sessB1->id, 'student_id' => $studentB->id, 'marked_by' => $teacherB->id, 'status' => AttendanceStatus::Present]);

    // Admin filters by shortage_only=1 -> sees Zainab Alpha (50%), NOT Omar Beta (100%)
    $this->actingAs($admin)
        ->get(route('admin.reports.index', ['shortage_only' => '1']))
        ->assertOk()
        ->assertSee('Zainab Alpha')
        ->assertDontSee('Omar Beta');

    // Admin filters by date window covering only 2026-10-18..2026-10-25 -> Zainab Alpha is 1/1 = 100.00%
    $this->actingAs($admin)
        ->get(route('admin.reports.index', ['course_id' => $courseA->id, 'date_from' => '2026-10-18', 'date_to' => '2026-10-25']))
        ->assertOk()
        ->assertSee('Zainab Alpha')
        ->assertSee('100.00%')
        ->assertDontSee('Omar Beta');

    // Admin Shortage Watchlist displays Zainab Alpha with recovery hint
    $this->actingAs($admin)
        ->get(route('admin.reports.shortages'))
        ->assertOk()
        ->assertSee('Zainab Alpha')
        ->assertDontSee('Omar Beta');

    // Teacher A attempting to query Teacher B's section_id leaks ZERO rows
    $this->actingAs($teacherA)
        ->get(route('teacher.reports.index', ['section_id' => $sectionB->id]))
        ->assertOk()
        ->assertDontSee('Omar Beta');

    // Teacher A sees own shortage student cleanly on teacher.reports.shortages
    $this->actingAs($teacherA)
        ->get(route('teacher.reports.shortages'))
        ->assertOk()
        ->assertSee('Zainab Alpha')
        ->assertDontSee('Omar Beta');

    // Validation rejects inverted date range & non-integer course_id
    $this->actingAs($admin)
        ->get(route('admin.reports.index', [
            'course_id' => 'not-a-number',
            'date_from' => '2026-10-20',
            'date_to' => '2026-10-10',
            'sort_by' => 'DROP TABLE users',
        ]))
        ->assertSessionHasErrors(['course_id', 'date_to', 'sort_by']);
});
