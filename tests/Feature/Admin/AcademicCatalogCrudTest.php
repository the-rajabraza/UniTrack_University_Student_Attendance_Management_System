<?php

declare(strict_types=1);

use App\Enums\SemesterStatus;
use App\Models\Course;
use App\Models\Department;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;

it('manages departments and safely blocks deleting departments that own courses', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'code' => 'ee',
            'name' => 'Department of Electrical Engineering',
            'description' => 'Circuits and embedded systems.',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.departments.index'));

    $dept = Department::query()->where('code', 'EE')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('admin.departments.index', ['search' => 'EE']))
        ->assertOk()
        ->assertSee('Department of Electrical Engineering');

    // Attach a course -> delete must be blocked gracefully
    Course::factory()->create(['department_id' => $dept->id]);

    $this->actingAs($admin)
        ->delete(route('admin.departments.destroy', $dept))
        ->assertSessionHas('warning');

    expect(Department::query()->whereKey($dept->id)->exists())->toBeTrue();

    // Empty department deletes cleanly
    $emptyDept = Department::factory()->create(['code' => 'TMP']);
    $this->actingAs($admin)
        ->delete(route('admin.departments.destroy', $emptyDept))
        ->assertRedirect(route('admin.departments.index'))
        ->assertSessionHas('success');

    expect(Department::query()->whereKey($emptyDept->id)->exists())->toBeFalse();
});

it('atomically switches the single current semester and rejects inverted date ranges', function (): void {
    $admin = User::factory()->admin()->create();
    $oldCurrent = Semester::factory()->current()->create([
        'code' => 'FALL-2026',
        'name' => 'Fall 2026',
    ]);

    // Invalid date range (end_date <= start_date) rejected
    $this->actingAs($admin)
        ->post(route('admin.semesters.store'), [
            'code' => 'SPR-2027',
            'name' => 'Spring 2027',
            'start_date' => '2027-06-01',
            'end_date' => '2027-02-01',
            'status' => SemesterStatus::Upcoming->value,
            'is_current' => '1',
        ])
        ->assertSessionHasErrors('end_date');

    // Valid creation with is_current=1 atomically clears oldCurrent
    $this->actingAs($admin)
        ->post(route('admin.semesters.store'), [
            'code' => 'spr-2027',
            'name' => 'Spring 2027',
            'start_date' => '2027-02-01',
            'end_date' => '2027-06-15',
            'status' => SemesterStatus::Active->value,
            'is_current' => '1',
        ])
        ->assertRedirect(route('admin.semesters.index'));

    $newCurrent = Semester::query()->where('code', 'SPR-2027')->firstOrFail();

    expect($newCurrent->is_current)->toBeTrue()
        ->and($oldCurrent->fresh()?->is_current)->toBeFalse();
});

it('manages courses and rejects non-numeric or out-of-range credit hours', function (): void {
    $admin = User::factory()->admin()->create();
    $dept = Department::factory()->create(['code' => 'SEN', 'is_active' => true]);

    // Text credit_hours and out-of-range values rejected
    foreach (['three', '0', '9', '3.5'] as $badCredits) {
        $this->actingAs($admin)
            ->post(route('admin.courses.store'), [
                'department_id' => $dept->id,
                'code' => 'SEN-401',
                'title' => 'Cloud Systems',
                'credit_hours' => $badCredits,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('credit_hours');
    }

    // Valid creation
    $this->actingAs($admin)
        ->post(route('admin.courses.store'), [
            'department_id' => $dept->id,
            'code' => 'sen-401',
            'title' => 'Cloud Engineering',
            'credit_hours' => '3',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.courses.index'));

    $course = Course::query()->where('code', 'SEN-401')->firstOrFail();
    expect($course->credit_hours)->toBe(3);

    // Deleting a course with sections is blocked cleanly
    Section::factory()->create(['course_id' => $course->id]);

    $this->actingAs($admin)
        ->delete(route('admin.courses.destroy', $course))
        ->assertSessionHas('warning');

    expect(Course::query()->whereKey($course->id)->exists())->toBeTrue();
});
