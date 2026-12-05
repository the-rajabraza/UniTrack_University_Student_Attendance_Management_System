<?php

declare(strict_types=1);

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;

it('validates teacher role assignment, numeric capacity, and unique section naming', function (): void {
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->student()->create();
    $course = Course::factory()->create(['is_active' => true]);
    $semester = Semester::factory()->current()->create();

    // Assigning a Student or Admin as teacher_id or non-numeric capacity fails validation
    $this->actingAs($admin)
        ->post(route('admin.sections.store'), [
            'course_id' => $course->id,
            'semester_id' => $semester->id,
            'teacher_id' => $student->id,
            'name' => 'BSE-6A',
            'capacity' => 'fifty',
        ])
        ->assertSessionHasErrors(['teacher_id', 'capacity']);

    $this->actingAs($admin)
        ->post(route('admin.sections.store'), [
            'course_id' => $course->id,
            'semester_id' => $semester->id,
            'teacher_id' => $admin->id,
            'name' => 'BSE-6A',
            'capacity' => '40',
        ])
        ->assertSessionHasErrors('teacher_id');

    // Valid section creation succeeds and opens Section Command View
    $response = $this->actingAs($admin)
        ->post(route('admin.sections.store'), [
            'course_id' => $course->id,
            'semester_id' => $semester->id,
            'teacher_id' => $teacher->id,
            'name' => 'bse-6a',
            'room' => 'Lab-302',
            'capacity' => '40',
            'schedule_summary' => 'Mon / Wed 10:00 - 11:30',
            'is_active' => '1',
        ]);

    $section = Section::query()->where('name', 'BSE-6A')->firstOrFail();
    $response->assertRedirect(route('admin.sections.show', $section));

    $this->actingAs($admin)
        ->get(route('admin.sections.show', $section))
        ->assertOk()
        ->assertSee('BSE-6A')
        ->assertSee($teacher->name);

    // Duplicate (course_id, semester_id, name) rejected
    $this->actingAs($admin)
        ->post(route('admin.sections.store'), [
            'course_id' => $course->id,
            'semester_id' => $semester->id,
            'teacher_id' => $teacher->id,
            'name' => 'BSE-6A',
            'capacity' => '40',
        ])
        ->assertSessionHasErrors('name');
});

it('bulk-enrolls 10 students atomically, blocks duplicates and capacity overflows, and preserves history on status drop', function (): void {
    $admin = User::factory()->admin()->create();
    $section = Section::factory()->create(['capacity' => 11]);
    $students = User::factory()->student()->count(10)->create();

    // Atomic bulk enrollment of 10 students
    $this->actingAs($admin)
        ->post(route('admin.sections.enrollments.store', $section), [
            'student_ids' => $students->pluck('id')->all(),
        ])
        ->assertRedirect(route('admin.sections.show', $section))
        ->assertSessionHas('success');

    expect(Enrollment::query()->where('section_id', $section->id)->active()->count())->toBe(10);

    // Duplicate single enrollment blocked cleanly
    $this->actingAs($admin)
        ->post(route('admin.sections.enrollments.store', $section), [
            'student_ids' => [$students->first()->id],
        ])
        ->assertSessionHas('error');

    expect(Enrollment::query()->where('section_id', $section->id)->count())->toBe(10);

    // Enrolling 2 more students when only 1 seat remains rolls back atomically (0 inserted)
    $overflowStudents = User::factory()->student()->count(2)->create();
    $this->actingAs($admin)
        ->post(route('admin.sections.enrollments.store', $section), [
            'student_ids' => $overflowStudents->pluck('id')->all(),
        ])
        ->assertSessionHas('error');

    expect(Enrollment::query()->where('section_id', $section->id)->count())->toBe(10);

    // Enrolling 1 student fills capacity (11/11)
    $this->actingAs($admin)
        ->post(route('admin.sections.enrollments.store', $section), [
            'student_ids' => [$overflowStudents->first()->id],
        ])
        ->assertSessionHas('success');

    expect(Enrollment::query()->where('section_id', $section->id)->active()->count())->toBe(11);

    // Dropping a student updates status to `dropped` without deleting the enrollment record
    $enrollment = Enrollment::query()->where('section_id', $section->id)->firstOrFail();
    $this->actingAs($admin)
        ->patch(route('admin.sections.enrollments.update-status', [$section, $enrollment]), [
            'status' => EnrollmentStatus::Dropped->value,
        ])
        ->assertRedirect(route('admin.sections.show', $section))
        ->assertSessionHas('success');

    expect($enrollment->refresh()->status)->toBe(EnrollmentStatus::Dropped)
        ->and(Enrollment::query()->where('section_id', $section->id)->active()->count())->toBe(10);

    // Attempting to enroll a Teacher (non-student) fails validation
    $teacher = User::factory()->teacher()->create();
    $this->actingAs($admin)
        ->post(route('admin.sections.enrollments.store', $section), [
            'student_ids' => [$teacher->id],
        ])
        ->assertSessionHasErrors('student_ids.0');
});
