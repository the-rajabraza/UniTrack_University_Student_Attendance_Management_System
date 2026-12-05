<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;

it('renders the dark profile settings screen', function (): void {
    $user = User::factory()->student()->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Profile Settings');
});

it('updates allowed profile fields and supports opting into or out of optional email notifications', function (): void {
    $student = User::factory()->student()->withoutEmail()->create([
        'name' => 'Amina Tariq',
    ]);

    // Opt in by adding an email address
    $this->actingAs($student)
        ->patch(route('profile.update'), [
            'name' => 'Amina Tariq Khan',
            'email' => 'AMINA.KHAN@UNITRACK.EDU',
            'phone' => '+92 301 7654321',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $student->refresh();
    expect($student->name)->toBe('Amina Tariq Khan')
        ->and($student->email)->toBe('amina.khan@unitrack.edu')
        ->and($student->hasNotificationEmail())->toBeTrue()
        ->and($student->phone)->toBe('+923017654321');

    // Opt out by clearing email address
    $this->actingAs($student)
        ->patch(route('profile.update'), [
            'name' => 'Amina Tariq Khan',
            'email' => '',
            'phone' => '',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $student->refresh();
    expect($student->email)->toBeNull()
        ->and($student->hasNotificationEmail())->toBeFalse()
        ->and($student->phone)->toBeNull();
});

it('prevents privilege escalation or altering institutional identifiers via profile update', function (): void {
    $this->seed(RoleSeeder::class);
    $adminRole = Role::query()->where('slug', UserRole::Admin->value)->firstOrFail();
    $otherDepartment = Department::factory()->create();

    $student = User::factory()->student()->create([
        'roll_number' => 'CSC-24S-050',
    ]);
    $originalDepartmentId = $student->department_id;

    $this->actingAs($student)
        ->patch(route('profile.update'), [
            'name' => 'Hamza Ali',
            'email' => 'hamza@unitrack.edu',
            'role_id' => $adminRole->id,
            'roll_number' => 'CSC-24S-999',
            'employee_id' => 'ADM-0001',
            'department_id' => $otherDepartment->id,
            'is_active' => false,
        ])
        ->assertSessionHasNoErrors();

    $student->refresh();

    expect($student->isStudent())->toBeTrue()
        ->and($student->roll_number)->toBe('CSC-24S-050')
        ->and($student->employee_id)->toBeNull()
        ->and($student->department_id)->toBe($originalDepartmentId)
        ->and($student->is_active)->toBeTrue();
});

it('rejects digits in name and non-numeric phone values on profile update', function (): void {
    $student = User::factory()->student()->create();

    $this->actingAs($student)
        ->patch(route('profile.update'), [
            'name' => 'BadName99',
            'email' => 'not-valid',
            'phone' => 'phone-abc',
        ])
        ->assertSessionHasErrors(['name', 'email', 'phone']);
});
