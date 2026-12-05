<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies that the authenticated user account remains active (`is_active = true`).
 *
 * If an Administrator suspends an active session's account, this middleware
 * immediately revokes the session, rotates the CSRF token, and returns the user
 * to the login screen with an informative message.
 */
final class EnsureAccountIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param Closure(Request): (Response) $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'login' => 'Your UniTrack account has been deactivated. Please contact an Administrator.',
                ]);
        }

        return $next($request);
    }
}
