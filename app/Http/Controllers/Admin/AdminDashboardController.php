<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\AdminDashboardService;
use Illuminate\View\View;

/**
 * Thin Administrator controller rendering university-wide SQL KPIs, dark Chart.js
 * analytics, top shortage sections, and recent immutable attendance audits.
 */
final class AdminDashboardController extends Controller
{
    public function __construct(
        private readonly AdminDashboardService $dashboardService,
    ) {}

    public function __invoke(): View
    {
        return view('admin.dashboard', $this->dashboardService->getDashboardData());
    }
}
