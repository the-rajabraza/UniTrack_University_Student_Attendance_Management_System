<?php

declare(strict_types=1);

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\User;

it('streams formula-safe UTF-8 CSV and branded PDF exports across portals and blocks unauthorized export access', function (): void {
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->student()->create([
        'name' => '=CMD|calc',
        'roll_number' => 'CSC-24S-099',
        'email' => 'formula@unitrack.edu',
    ]);

    $section = Section::factory()->create(['teacher_id' => $teacher->id, 'name' => 'BSE-8A']);
    Enrollment::factory()->create([
        'section_id' => $section->id,
        'student_id' => $student->id,
        'status' => EnrollmentStatus::Active,
    ]);

    // 1 marked Absent session -> 0.00% shortage
    $session = ClassSession::factory()->create([
        'section_id' => $section->id,
        'created_by' => $teacher->id,
        'session_date' => '2026-10-15',
        'marked_at' => now(),
    ]);
    Attendance::factory()->create([
        'class_session_id' => $session->id,
        'student_id' => $student->id,
        'marked_by' => $teacher->id,
        'status' => AttendanceStatus::Absent,
    ]);

    // 1. Admin CSV Export returns 200, UTF-8 BOM, attachment header, and neutralizes `=CMD|calc`
    $csvResponse = $this->actingAs($admin)->get(route('admin.reports.export.csv'));
    $csvResponse->assertOk();
    expect($csvResponse->headers->get('Content-Type'))->toContain('text/csv')
        ->and($csvResponse->headers->get('Content-Disposition'))->toContain('attachment');

    $csvContent = $csvResponse->streamedContent();
    expect(str_starts_with($csvContent, "\xEF\xBB\xBF"))->toBeTrue()
        ->and($csvContent)->toContain('CSC-24S-099')
        ->and($csvContent)->toContain("'=CMD|calc");

    // 2. Admin Shortage CSV Export
    $shortageCsv = $this->actingAs($admin)->get(route('admin.reports.shortages.export.csv'));
    $shortageCsv->assertOk();
    expect($shortageCsv->streamedContent())->toContain('Classes Needed to Reach 75%')
        ->and($shortageCsv->streamedContent())->toContain('CSC-24S-099');

    // 3. Admin PDF & Shortage PDF Exports return valid %PDF- binary
    $pdfResponse = $this->actingAs($admin)->get(route('admin.reports.export.pdf'));
    $pdfResponse->assertOk();
    expect($pdfResponse->headers->get('Content-Type'))->toContain('application/pdf')
        ->and(str_starts_with((string) $pdfResponse->getContent(), '%PDF-'))->toBeTrue();

    $shortagePdf = $this->actingAs($admin)->get(route('admin.reports.shortages.export.pdf'));
    $shortagePdf->assertOk();
    expect(str_starts_with((string) $shortagePdf->getContent(), '%PDF-'))->toBeTrue();

    // 4. Teacher & Student personal exports work seamlessly
    $teacherCsv = $this->actingAs($teacher)->get(route('teacher.reports.export.csv'));
    $teacherCsv->assertOk();
    expect($teacherCsv->streamedContent())->toContain('CSC-24S-099');

    $studentPdf = $this->actingAs($student)->get(route('student.reports.export.pdf'));
    $studentPdf->assertOk();
    expect(str_starts_with((string) $studentPdf->getContent(), '%PDF-'))->toBeTrue();

    // 5. Student attempting to access Admin university-wide report exports is blocked with 403
    $this->actingAs($student)->get(route('admin.reports.export.csv'))->assertForbidden();
    $this->actingAs($student)->get(route('admin.reports.export.pdf'))->assertForbidden();
    $this->actingAs($student)->get(route('teacher.reports.export.csv'))->assertForbidden();
});
