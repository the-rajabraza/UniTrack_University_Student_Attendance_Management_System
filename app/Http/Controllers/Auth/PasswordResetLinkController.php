<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * Issues self-service password reset links for accounts that have an email on file.
 *
 * Returns a non-enumerating status message regardless of whether the email exists,
 * protecting user privacy while guiding email-less accounts to contact an Admin.
 */
final class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Validate email input and dispatch a password reset link when applicable.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:191'],
        ]);

        $normalizedEmail = mb_strtolower(trim((string) $validated['email']));

        Password::sendResetLink(['email' => $normalizedEmail]);

        return back()->with(
            'status',
            'If an active UniTrack account with that email address exists, a password reset link has been sent. Accounts without an email on file should contact an Administrator.',
        );
    }
}
