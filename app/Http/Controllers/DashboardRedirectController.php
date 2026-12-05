<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Dispatches root and `/dashboard` requests to the authenticated user's
 * role-specific portal (`admin.dashboard`, `teacher.dashboard`, or `student.dashboard`).
 */
final class DashboardRedirectController extends Controller
{
    /**
     * Redirect root visitors directly to their portal or the UniTrack login screen.
     */
    public function home(Request $request): RedirectResponse
    {
        if ($request->user() === null) {
            return redirect()->route('login');
        }

        return $this->dashboard($request);
    }

    /**
     * Redirect authenticated users to their role's primary dashboard route.
     */
    public function dashboard(Request $request): RedirectResponse
    {
        $role = $request->user()?->roleEnum() ?? UserRole::Student;

        return redirect()->route($role->dashboardRoute());
    }
}
