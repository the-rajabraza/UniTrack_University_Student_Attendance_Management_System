<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('updates the authenticated user password when current password and policy are satisfied', function (): void {
    $user = User::factory()->student()->create();

    $response = $this->actingAs($user)
        ->from(route('profile.edit'))
        ->put(route('password.update'), [
            'current_password' => 'Password@123',
            'password' => 'UpdatedPass@2026!',
            'password_confirmation' => 'UpdatedPass@2026!',
        ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect(Hash::check('UpdatedPass@2026!', (string) $user->refresh()->password))->toBeTrue();
});

it('rejects weak new passwords and wrong current passwords', function (): void {
    $user = User::factory()->student()->create();

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->put(route('password.update'), [
            'current_password' => 'WrongPass@123',
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ])
        ->assertSessionHasErrorsIn('updatePassword', ['current_password', 'password'])
        ->assertRedirect(route('profile.edit'));
});
