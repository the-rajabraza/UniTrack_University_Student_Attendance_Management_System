<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\TeacherDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin Teacher controller rendering assigned-section KPIs, sub-60s quick marking
 * shortcuts, dark Chart.js analytics, recent sessions, and at-risk students.
 */
final class TeacherDashboardController extends Controller
{
    public function __construct(
        private readonly TeacherDashboardService $dashboardService,
    ) {}

    public function __invoke(Request $request): View
    {
        return view('teacher.dashboard', $this->dashboardService->getDashboardData($request->user()->id));
    }
}
