<?php

declare(strict_types=1);

use App\Models\User;

it('renders the dark academic login screen', function (): void {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Student ID, Employee ID, or Email');
});

it('authenticates a student using student id case-insensitively and records last login', function (): void {
    $student = User::factory()->student()->create([
        'roll_number' => 'CSC-24S-050',
        'email' => null,
    ]);

    $response = $this->post(route('login'), [
        'login' => 'csc-24s-050',
        'password' => 'Password@123',
    ]);

    $this->assertAuthenticatedAs($student);
    $response->assertRedirect(route('student.dashboard', absolute: false));
    expect($student->fresh()?->last_login_at)->not->toBeNull();
});

it('authenticates a teacher without an email using employee id', function (): void {
    $teacher = User::factory()->teacher()->withoutEmail()->create([
        'employee_id' => 'FAC-1004',
    ]);

    $response = $this->post(route('login'), [
        'login' => 'FAC-1004',
        'password' => 'Password@123',
    ]);

    $this->assertAuthenticatedAs($teacher);
    $response->assertRedirect(route('teacher.dashboard', absolute: false));
});

it('authenticates an administrator using email address', function (): void {
    $admin = User::factory()->admin()->create([
        'email' => 'admin@unitrack.edu',
    ]);

    $response = $this->post(route('login'), [
        'login' => 'ADMIN@UNITRACK.EDU',
        'password' => 'Password@123',
    ]);

    $this->assertAuthenticatedAs($admin);
    $response->assertRedirect(route('admin.dashboard', absolute: false));
});

it('rejects invalid passwords and deactivated accounts', function (): void {
    $inactiveStudent = User::factory()->student()->inactive()->create([
        'roll_number' => 'SEN-24F-099',
    ]);

    $this->post(route('login'), [
        'login' => 'SEN-24F-099',
        'password' => 'WrongPass@123',
    ])->assertSessionHasErrors('login');

    $this->assertGuest();

    $this->post(route('login'), [
        'login' => 'SEN-24F-099',
        'password' => 'Password@123',
    ])->assertSessionHasErrors('login');

    $this->assertGuest();
});

it('logs an authenticated user out and redirects to login', function (): void {
    $student = User::factory()->student()->create();

    $response = $this->actingAs($student)->post(route('logout'));

    $this->assertGuest();
    $response->assertRedirect(route('login'));
});

it('rate limits excessive login attempts with HTTP 429', function (): void {
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('login'), [
            'login' => 'CSC-24S-999',
            'password' => 'WrongPass@123',
        ])->assertStatus(302);
    }

    $this->post(route('login'), [
        'login' => 'CSC-24S-999',
        'password' => 'WrongPass@123',
    ])->assertStatus(429);
});
