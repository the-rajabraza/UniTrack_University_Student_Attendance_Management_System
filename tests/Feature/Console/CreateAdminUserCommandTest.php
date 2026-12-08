<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('creates an active administrator with email via command options', function (): void {
    $this->artisan('unitrack:create-admin', [
        '--name' => 'Dr. Production Admin',
        '--employee-id' => 'adm-9001',
        '--email' => 'PROD.ADMIN@UNITRACK.EDU',
        '--password' => 'StrongPass@2026!',
    ])
        ->expectsOutputToContain('Administrator account created: Dr. Production Admin (ADM-9001)')
        ->assertSuccessful();

    $admin = User::query()->where('employee_id', 'ADM-9001')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->name)->toBe('Dr. Production Admin')
        ->and($admin->email)->toBe('prod.admin@unitrack.edu')
        ->and($admin->role->slug)->toBe(UserRole::Admin->value)
        ->and($admin->is_active)->toBeTrue()
        ->and(Hash::check('StrongPass@2026!', $admin->password))->toBeTrue();
});

it('creates an active administrator without email when email option is omitted', function (): void {
    $this->artisan('unitrack:create-admin', [
        '--name' => 'No Mail Admin',
        '--employee-id' => 'ADM-9002',
        '--password' => 'StrongPass@2026!',
    ])
        ->expectsOutputToContain('No email set')
        ->assertSuccessful();

    $admin = User::query()->where('employee_id', 'ADM-9002')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->email)->toBeNull()
        ->and($admin->hasNotificationEmail())->toBeFalse()
        ->and($admin->isAdmin())->toBeTrue();
});

it('creates an active administrator interactively via prompts', function (): void {
    $this->artisan('unitrack:create-admin')
        ->expectsQuestion('Administrator full name', 'Interactive Admin')
        ->expectsQuestion('Employee ID (e.g. ADM-0001)', 'ADM-9003')
        ->expectsQuestion('Optional email address (press Enter to leave blank)', '')
        ->expectsQuestion('Strong password (min 8 chars, mixed case, number, symbol)', 'StrongPass@2026!')
        ->expectsOutputToContain('Administrator account created: Interactive Admin (ADM-9003)')
        ->assertSuccessful();

    expect(User::query()->where('employee_id', 'ADM-9003')->exists())->toBeTrue();
});

it('fails validation when employee id is duplicated or password is weak', function (): void {
    $this->artisan('unitrack:create-admin', [
        '--name' => 'First Admin',
        '--employee-id' => 'ADM-9004',
        '--password' => 'StrongPass@2026!',
    ])->assertSuccessful();

    $this->artisan('unitrack:create-admin', [
        '--name' => 'Duplicate Admin',
        '--employee-id' => 'ADM-9004',
        '--password' => 'weak',
    ])->assertFailed();

    expect(User::query()->where('employee_id', 'ADM-9004')->count())->toBe(1);
});
