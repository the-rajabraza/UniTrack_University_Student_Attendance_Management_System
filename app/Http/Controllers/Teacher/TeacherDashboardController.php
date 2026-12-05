<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Displays the Teacher Portal landing dashboard (expanded with assigned-class KPIs
 * and sub-60s quick marking shortcuts in Phase 8.1).
 */
final class TeacherDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('portals.dashboard', [
            'user' => $request->user(),
            'portalTitle' => 'Teacher Portal',
            'portalSubtitle' => 'Manage assigned course sections, record class sessions, and review student leave requests.',
        ]);
    }
}
