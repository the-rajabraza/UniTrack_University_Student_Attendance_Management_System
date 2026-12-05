<?php

declare(strict_types=1);

use App\Enums\EnrollmentStatus;
use App\Exceptions\InvalidDomainTransitionException;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;
use App\Services\Academic\SectionService;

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

it('prevents lowering section capacity below the number of active enrolled students', function (): void {
    $admin = User::factory()->admin()->create();
    $section = Section::factory()->create(['capacity' => 10]);
    $students = User::factory()->student()->count(5)->create();

    foreach ($students as $student) {
        Enrollment::factory()->create([
            'section_id' => $section->id,
            'student_id' => $student->id,
            'status' => EnrollmentStatus::Active,
        ]);
    }

    // Edit form displays active enrollment floor hint
    $this->actingAs($admin)
        ->get(route('admin.sections.edit', $section))
        ->assertOk()
        ->assertSee('Min 5–500 (5 active enrolled)');

    // Lowering capacity to 4 when 5 active students are enrolled must fail validation
    $this->actingAs($admin)
        ->put(route('admin.sections.update', $section), [
            'course_id' => $section->course_id,
            'semester_id' => $section->semester_id,
            'teacher_id' => $section->teacher_id,
            'name' => $section->name,
            'capacity' => '4',
            'is_active' => '1',
        ])
        ->assertSessionHasErrors('capacity');

    expect($section->fresh()?->capacity)->toBe(10);

    // Direct service invocation also rejects capacity below active enrollment count
    expect(fn (): Section => app(SectionService::class)->update($section, [
        'course_id' => $section->course_id,
        'semester_id' => $section->semester_id,
        'teacher_id' => $section->teacher_id,
        'name' => $section->name,
        'capacity' => 4,
        'is_active' => true,
    ]))->toThrow(InvalidDomainTransitionException::class);

    // Lowering capacity to exact active count (5) succeeds and returns to sections list
    $this->actingAs($admin)
        ->put(route('admin.sections.update', $section), [
            'course_id' => $section->course_id,
            'semester_id' => $section->semester_id,
            'teacher_id' => $section->teacher_id,
            'name' => $section->name,
            'capacity' => '5',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.sections.index'))
        ->assertSessionHasNoErrors();

    expect($section->fresh()?->capacity)->toBe(5);

    // After dropping 1 student (active becomes 4), lowering capacity to 4 now succeeds
    $enrollment = Enrollment::query()->where('section_id', $section->id)->firstOrFail();
    $enrollment->update(['status' => EnrollmentStatus::Dropped]);

    $this->actingAs($admin)
        ->put(route('admin.sections.update', $section), [
            'course_id' => $section->course_id,
            'semester_id' => $section->semester_id,
            'teacher_id' => $section->teacher_id,
            'name' => $section->name,
            'capacity' => '4',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.sections.index'))
        ->assertSessionHasNoErrors();

    expect($section->fresh()?->capacity)->toBe(4);
});
