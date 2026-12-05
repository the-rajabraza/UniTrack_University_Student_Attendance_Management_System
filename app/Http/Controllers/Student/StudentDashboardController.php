<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Displays the Student Portal landing dashboard (expanded with per-course attendance
 * percentages, 75% shortage badges, and recovery targets in Phase 8.1).
 */
final class StudentDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('portals.dashboard', [
            'user' => $request->user(),
            'portalTitle' => 'Student Portal',
            'portalSubtitle' => 'Track real-time course attendance, 75% threshold standing, and leave applications.',
        ]);
    }
}
