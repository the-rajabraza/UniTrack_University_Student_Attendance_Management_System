<?php

declare(strict_types=1);

use App\Models\User;

it('confirms password cleanly even for users who have no email address on file', function (): void {
    $user = User::factory()->student()->withoutEmail()->create();

    $this->actingAs($user)
        ->get(route('password.confirm'))
        ->assertOk();

    $this->actingAs($user)
        ->post(route('password.confirm'), [
            'password' => 'Password@123',
        ])
        ->assertRedirect(route('student.dashboard', absolute: false))
        ->assertSessionHasNoErrors();
});

it('rejects invalid passwords on password confirmation', function (): void {
    $user = User::factory()->student()->withoutEmail()->create();

    $this->actingAs($user)
        ->post(route('password.confirm'), [
            'password' => 'WrongPass@123',
        ])
        ->assertSessionHasErrors('password');
});
