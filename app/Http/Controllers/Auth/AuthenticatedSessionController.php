<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Handles UniTrack session login and logout using Roll Number, Employee ID, or Email.
 */
final class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    /**
     * Display the dark cozy academic login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Authenticate credentials, regenerate the session ID, and dispatch to the user's portal.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $user = $request->authenticate($this->userRepository);

        $request->session()->regenerate();

        $portalRoute = $user->roleEnum()?->dashboardRoute() ?? 'dashboard';

        return redirect()->intended(route($portalRoute, absolute: false));
    }

    /**
     * Destroy the authenticated session and rotate the CSRF token.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
