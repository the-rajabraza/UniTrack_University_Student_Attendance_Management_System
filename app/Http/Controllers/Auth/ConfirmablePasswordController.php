<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Re-confirms the authenticated user's password via `Hash::check()`.
 *
 * Avoids `Auth::validate(['email' => ...])` so users without an optional email
 * address can still confirm their password cleanly.
 */
final class ConfirmablePasswordController extends Controller
{
    public function show(): View
    {
        return view('auth.confirm-password');
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $password = (string) $request->input('password', '');

        if ($user === null || ! Hash::check($password, (string) $user->password)) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        $request->session()->put('auth.password_confirmed_at', time());

        $portalRoute = $user->roleEnum()?->dashboardRoute() ?? 'dashboard';

        return redirect()->intended(route($portalRoute, absolute: false));
    }
}
