<?php

declare(strict_types=1);

use App\Enums\AttendanceStatus;
use App\Enums\LeaveRequestStatus;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;

it('renders the fluid dark app shell with role-specific navigation, current semester, and zero in-app notification bell', function (): void {
    Semester::factory()->current()->create(['code' => 'FALL-2026', 'name' => 'Fall 2026']);

    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->student()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Administrator Dashboard')
        ->assertSee('Academic Setup')
        ->assertSee('Attendance Audits')
        ->assertSee('Fall 2026')
        ->assertDontSee('/notifications');

    $this->actingAs($teacher)
        ->get(route('teacher.dashboard'))
        ->assertOk()
        ->assertSee('Teacher Dashboard')
        ->assertSee('Leave Review Queue')
        ->assertSee('Fall 2026');

    $this->actingAs($student)
        ->withSession(['success' => 'Welcome to UniTrack'])
        ->get(route('student.dashboard'))
        ->assertOk()
        ->assertSee('Student Dashboard')
        ->assertSee('My Attendance')
        ->assertSee('Welcome to UniTrack');
});

it('renders custom branded dark 403 and 404 error pages without leaking debug details', function (): void {
    $student = User::factory()->student()->create();

    $this->actingAs($student)
        ->get(route('admin.dashboard'))
        ->assertForbidden()
        ->assertSee('HTTP 403')
        ->assertSee('Access Denied')
        ->assertSee('Return to My Portal');

    $this->actingAs($student)
        ->get('/non-existent-unitrack-route-xyz')
        ->assertNotFound()
        ->assertSee('HTTP 404')
        ->assertSee('Page Not Found')
        ->assertSee('Return to My Portal');
});

it('compiles and renders all reusable dark UI primitives and strict type-locked input components cleanly', function (): void {
    view()->share('errors', new ViewErrorBag);

    $html = Blade::render(<<<'BLADE'
        <x-ui.card title="Demo Card" subtitle="Container query card">
            <x-ui.stat-card label="Attendance Rate" value="84.25%" accent="emerald" icon="check" />
            <x-ui.status-badge :enum="$present" />
            <x-ui.status-badge :enum="$pending" />
            <x-ui.status-badge variant="shortage" label="Shortage (<75%)" />
            <x-ui.alert variant="warning" title="Approaching Threshold">Keep attending classes.</x-ui.alert>
            <x-ui.progress-bar :percentage="72.5" />
            <x-ui.progress-bar :percentage="null" />
            <x-ui.button variant="primary">Save</x-ui.button>
            <x-ui.empty-state title="No Records" description="Create your first session." />
            <x-ui.modal name="confirm-demo" title="Confirm Action">Body</x-ui.modal>
            <x-ui.data-table>
                <x-slot:head><tr><th>Student</th></tr></x-slot:head>
                <tr><td>Hamza Ali</td></tr>
                <x-slot:mobile><div>Hamza Ali</div></x-slot:mobile>
            </x-ui.data-table>

            <x-form.numeric-input name="credit_hours" label="Credit Hours" :min="1" :max="6" />
            <x-form.code-input name="roll_number" label="Student ID" mode="studentId" />
            <x-form.code-input name="course_code" label="Course Code" mode="code" />
            <x-form.code-input name="dept_code" label="Dept Code" mode="alphaCode" />
            <x-form.phone-input name="phone" label="Phone" />
            <x-form.select name="semester_id" label="Semester"><option value="1">Fall 2026</option></x-form.select>
            <x-form.date-input name="session_date" label="Session Date" />
            <x-form.time-input name="start_time" label="Start Time" />
            <x-form.textarea name="reason" label="Reason" :maxlength="500" />
        </x-ui.card>
    BLADE, [
        'present' => AttendanceStatus::Present,
        'pending' => LeaveRequestStatus::Pending,
    ]);

    expect($html)
        ->toContain('Demo Card')
        ->toContain('84.25%')
        ->toContain('Present')
        ->toContain('Pending Review')
        ->toContain('Below 75% threshold')
        ->toContain('No sessions marked yet')
        ->toContain('inputmode="numeric"')
        ->toContain('pattern="[0-9]*"')
        ->toContain("strictInput('integer'")
        ->toContain("strictInput('studentId'")
        ->toContain('maxlength="11"')
        ->toContain('charCounter(');
});
