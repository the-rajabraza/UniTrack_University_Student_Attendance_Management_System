<?php

declare(strict_types=1);

use App\Exceptions\AttendanceEditWindowExpiredException;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;
use App\Services\Attendance\ClassSessionService;

it('allows an assigned teacher to schedule a session and blocks unassigned teachers with 403', function (): void {
    $semester = Semester::factory()->create([
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'is_current' => true,
    ]);
    $assignedTeacher = User::factory()->teacher()->create();
    $otherTeacher = User::factory()->teacher()->create();
    $section = Section::factory()->create([
        'semester_id' => $semester->id,
        'teacher_id' => $assignedTeacher->id,
    ]);

    // Assigned teacher views My Sections & creates a class session cleanly
    $this->actingAs($assignedTeacher)
        ->get(route('teacher.sections.index'))
        ->assertOk()
        ->assertSee($section->name);

    $this->actingAs($assignedTeacher)
        ->post(route('teacher.sections.sessions.store', $section), [
            'session_date' => '2026-10-15',
            'start_time' => '09:00',
            'end_time' => '10:30',
            'topic' => 'Repository Architecture & Clean Boundaries',
            'save_mode' => 'schedule_only',
        ])
        ->assertRedirect(route('teacher.sections.show', $section))
        ->assertSessionHasNoErrors();

    $session = ClassSession::query()->where('section_id', $section->id)->firstOrFail();
    expect($session->topic)->toBe('Repository Architecture & Clean Boundaries')
        ->and(substr((string) $session->start_time, 0, 5))->toBe('09:00');

    // Unassigned teacher receives 403 Forbidden on both viewing and scheduling
    $this->actingAs($otherTeacher)
        ->get(route('teacher.sections.show', $section))
        ->assertForbidden();

    $this->actingAs($otherTeacher)
        ->post(route('teacher.sections.sessions.store', $section), [
            'session_date' => '2026-10-16',
            'start_time' => '09:00',
            'end_time' => '10:30',
        ])
        ->assertForbidden();
});

it('rejects duplicate slot collisions, inverted time ranges, and out-of-semester dates with 422', function (): void {
    $semester = Semester::factory()->create([
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
    ]);
    $teacher = User::factory()->teacher()->create();
    $section = Section::factory()->create([
        'semester_id' => $semester->id,
        'teacher_id' => $teacher->id,
    ]);

    ClassSession::factory()->create([
        'section_id' => $section->id,
        'created_by' => $teacher->id,
        'session_date' => '2026-10-20',
        'start_time' => '11:00:00',
        'end_time' => '12:30:00',
    ]);

    // Duplicate (section_id, session_date, start_time) fails with 422
    $this->actingAs($teacher)
        ->post(route('teacher.sections.sessions.store', $section), [
            'session_date' => '2026-10-20',
            'start_time' => '11:00',
            'end_time' => '12:30',
        ])
        ->assertSessionHasErrors('start_time');

    // end_time <= start_time fails with 422
    $this->actingAs($teacher)
        ->post(route('teacher.sections.sessions.store', $section), [
            'session_date' => '2026-10-21',
            'start_time' => '14:00',
            'end_time' => '14:00',
        ])
        ->assertSessionHasErrors('end_time');

    // Out-of-semester session_date fails with 422
    $this->actingAs($teacher)
        ->post(route('teacher.sections.sessions.store', $section), [
            'session_date' => '2027-02-10',
            'start_time' => '10:00',
            'end_time' => '11:30',
        ])
        ->assertSessionHasErrors('session_date');
});

it('deletes unmarked sessions cleanly while protecting sessions that already own attendance records', function (): void {
    $semester = Semester::factory()->create([
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
    ]);
    $teacher = User::factory()->teacher()->create();
    $section = Section::factory()->create([
        'semester_id' => $semester->id,
        'teacher_id' => $teacher->id,
    ]);

    $unmarked = ClassSession::factory()->create([
        'section_id' => $section->id,
        'created_by' => $teacher->id,
        'session_date' => '2026-10-10',
        'marked_at' => null,
    ]);

    $this->actingAs($teacher)
        ->delete(route('teacher.sessions.destroy', $unmarked))
        ->assertRedirect(route('teacher.sections.show', $section));

    expect(ClassSession::query()->find($unmarked->id))->toBeNull();

    // Marked session with recorded attendance is protected against deletion
    $marked = ClassSession::factory()->create([
        'section_id' => $section->id,
        'created_by' => $teacher->id,
        'session_date' => '2026-10-12',
        'marked_at' => now(),
    ]);
    Attendance::factory()->create([
        'class_session_id' => $marked->id,
        'marked_by' => $teacher->id,
    ]);

    $this->actingAs($teacher)
        ->delete(route('teacher.sessions.destroy', $marked))
        ->assertSessionHas('warning');

    expect(ClassSession::query()->find($marked->id))->not->toBeNull();
});

it('allows editing an open session slot cleanly and blocks editing session slots after the 24-hour window closes', function (): void {
    $semester = Semester::factory()->create([
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
    ]);
    $teacher = User::factory()->teacher()->create();
    $section = Section::factory()->create([
        'semester_id' => $semester->id,
        'teacher_id' => $teacher->id,
    ]);

    $openSession = ClassSession::factory()->create([
        'section_id' => $section->id,
        'created_by' => $teacher->id,
        'session_date' => '2026-10-15',
        'start_time' => '09:00:00',
        'end_time' => '10:30:00',
        'marked_at' => now()->subHours(2),
        'is_locked' => false,
    ]);

    $expiredSession = ClassSession::factory()->expiredEditWindow()->create([
        'section_id' => $section->id,
        'created_by' => $teacher->id,
        'session_date' => '2026-10-01',
        'start_time' => '09:00:00',
        'end_time' => '10:30:00',
        'is_locked' => false,
    ]);

    // Open session renders clean unescaped card title and permits slot update
    $this->actingAs($teacher)
        ->get(route('teacher.sessions.edit', $openSession))
        ->assertOk()
        ->assertSee('Update Session Slot & Topic')
        ->assertDontSee('Update Session Slot &amp;amp; Topic', false);

    $this->actingAs($teacher)
        ->put(route('teacher.sessions.update', $openSession), [
            'session_date' => '2026-10-15',
            'start_time' => '10:00',
            'end_time' => '11:30',
            'topic' => 'Updated Lecture Topic',
        ])
        ->assertRedirect(route('teacher.sections.show', $section))
        ->assertSessionHasNoErrors();

    expect(substr((string) $openSession->fresh()?->start_time, 0, 5))->toBe('10:00');

    // Closed (past 24h) session rejects GET edit, PUT update, and direct service update
    $this->actingAs($teacher)
        ->get(route('teacher.sessions.edit', $expiredSession))
        ->assertForbidden();

    $this->actingAs($teacher)
        ->put(route('teacher.sessions.update', $expiredSession), [
            'session_date' => '2026-10-16',
            'start_time' => '14:00',
            'end_time' => '15:30',
            'topic' => 'Tampered Date',
        ])
        ->assertForbidden();

    expect(fn () => app(ClassSessionService::class)->update($expiredSession->fresh(), [
        'session_date' => '2026-10-16',
        'start_time' => '14:00',
        'end_time' => '15:30',
        'topic' => 'Tampered Date',
    ], $teacher))->toThrow(AttendanceEditWindowExpiredException::class);

    expect($expiredSession->fresh()?->session_date->toDateString())->toBe('2026-10-01');
});
