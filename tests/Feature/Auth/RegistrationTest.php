<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
});

it('renders the student self-registration screen with active departments only', function (): void {
    $activeDept = Department::factory()->create(['code' => 'CSC', 'name' => 'Computer Science', 'is_active' => true]);
    $inactiveDept = Department::factory()->inactive()->create(['code' => 'OLD', 'name' => 'Legacy Dept']);

    $this->get(route('register'))
        ->assertOk()
        ->assertSee($activeDept->name)
        ->assertDontSee($inactiveDept->name);
});

it('registers a student with optional email and forces student role despite spoofed payload', function (): void {
    $department = Department::factory()->create(['is_active' => true]);
    $adminRole = Role::query()->where('slug', UserRole::Admin->value)->firstOrFail();

    $response = $this->post(route('register'), [
        'name' => '  <b>Hamza</b> Ali  ',
        'roll_number' => 'csc-24s-050',
        'department_id' => $department->id,
        'email' => '  Hamza.Ali@UniTrack.EDU  ',
        'phone' => '+92 300 1234567',
        'password' => 'StrongPass@123',
        'password_confirmation' => 'StrongPass@123',
        // Malicious privilege-escalation payload — must be completely ignored.
        'role_id' => $adminRole->id,
        'role' => 'admin',
        'employee_id' => 'ADM-9999',
        'is_active' => false,
    ]);

    $response->assertRedirect(route('student.dashboard'));
    $this->assertAuthenticated();

    $student = User::query()->where('roll_number', 'CSC-24S-050')->firstOrFail();

    expect($student->isStudent())->toBeTrue()
        ->and($student->isAdmin())->toBeFalse()
        ->and($student->name)->toBe('Hamza Ali')
        ->and($student->email)->toBe('hamza.ali@unitrack.edu')
        ->and($student->hasNotificationEmail())->toBeTrue()
        ->and($student->phone)->toBe('+923001234567')
        ->and($student->employee_id)->toBeNull()
        ->and($student->is_active)->toBeTrue();
});

it('registers a student cleanly without an email address', function (): void {
    $department = Department::factory()->create(['is_active' => true]);

    $response = $this->post(route('register'), [
        'name' => 'Fatima Zahra',
        'roll_number' => 'SEN-24F-012',
        'department_id' => $department->id,
        'email' => '',
        'phone' => '',
        'password' => 'StrongPass@123',
        'password_confirmation' => 'StrongPass@123',
    ]);

    $response->assertRedirect(route('student.dashboard'));

    $student = User::query()->where('roll_number', 'SEN-24F-012')->firstOrFail();

    expect($student->email)->toBeNull()
        ->and($student->hasNotificationEmail())->toBeFalse()
        ->and($student->isStudent())->toBeTrue();
});

it('rejects invalid student ids, digits in name, letters in phone, and weak passwords', function (): void {
    $department = Department::factory()->create(['is_active' => true]);

    $this->post(route('register'), [
        'name' => 'Hamza123',
        'roll_number' => 'FA24-BSE-042',
        'department_id' => $department->id,
        'email' => 'not-an-email',
        'phone' => 'abc-12345',
        'password' => 'weakpass',
        'password_confirmation' => 'weakpass',
    ])->assertSessionHasErrors([
        'name',
        'roll_number',
        'email',
        'phone',
        'password',
    ]);

    $this->assertGuest();
});

it('rate limits excessive registration submissions per IP with HTTP 429', function (): void {
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('register'), [
            'name' => 'Bad123',
            'roll_number' => 'BAD',
        ])->assertStatus(302);
    }

    $this->post(route('register'), [
        'name' => 'Bad123',
        'roll_number' => 'BAD',
    ])->assertStatus(429);
});
