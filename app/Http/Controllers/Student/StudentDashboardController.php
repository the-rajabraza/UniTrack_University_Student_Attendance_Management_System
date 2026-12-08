<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\StudentDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin Student controller rendering personal attendance standing, `< 75.00%`
 * shortage recovery warnings, course chart analytics, and recent lecture history.
 */
final class StudentDashboardController extends Controller
{
    public function __construct(
        private readonly StudentDashboardService $dashboardService,
    ) {}

    public function __invoke(Request $request): View
    {
        return view('student.dashboard', $this->dashboardService->getDashboardData($request->user()->id));
    }
}
