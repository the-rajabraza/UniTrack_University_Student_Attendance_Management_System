<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

it('renders the dark password reset request screen', function (): void {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('Reset your password');
});

it('sends a password reset link for an account with an email and returns a non-enumerating notice', function (): void {
    Notification::fake();

    $user = User::factory()->student()->create([
        'email' => 'student01@unitrack.edu',
    ]);

    $this->post(route('password.email'), ['email' => 'student01@unitrack.edu'])
        ->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPassword::class);

    // Non-existent email returns the exact same non-enumerating status notice without error.
    $this->post(route('password.email'), ['email' => 'unknown@unitrack.edu'])
        ->assertSessionHas('status')
        ->assertSessionHasNoErrors();
});

it('resets password with a valid token and strong password', function (): void {
    Notification::fake();

    $user = User::factory()->student()->create([
        'email' => 'reset.student@unitrack.edu',
    ]);

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
        $this->get(route('password.reset', ['token' => $notification->token]))
            ->assertOk();

        $this->post(route('password.store'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'NewStrong@2026!',
            'password_confirmation' => 'NewStrong@2026!',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});

it('rate limits password reset requests with HTTP 429', function (): void {
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('password.email'), [
            'email' => 'throttle.test@unitrack.edu',
        ])->assertStatus(302);
    }

    $this->post(route('password.email'), [
        'email' => 'throttle.test@unitrack.edu',
    ])->assertStatus(429);
});
