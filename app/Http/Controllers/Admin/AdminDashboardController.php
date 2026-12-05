<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Displays the Administrator Portal landing dashboard (expanded with full SQL KPIs
 * and Chart.js analytics in Phase 8.1).
 */
final class AdminDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('portals.dashboard', [
            'user' => $request->user(),
            'portalTitle' => 'Administrator Portal',
            'portalSubtitle' => 'University-wide academic catalog, attendance oversight, and institutional reports.',
        ]);
    }
}
