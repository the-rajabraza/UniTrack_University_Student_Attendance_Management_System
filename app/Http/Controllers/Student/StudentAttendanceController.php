<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Services\Attendance\StudentAttendanceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin Student controller for personal course attendance standings, `< 75.00%`
 * recovery hints, and lecture-by-lecture session histories.
 */
final class StudentAttendanceController extends Controller
{
    public function __construct(
        private readonly StudentAttendanceService $studentAttendanceService,
    ) {}

    public function index(Request $request): View
    {
        $overview = $this->studentAttendanceService->getOverviewForStudent($request->user()->id);

        return view('student.attendance.index', $overview);
    }

    public function showSection(Request $request, Section $section): View
    {
        $this->authorize('view', $section);

        $detail = $this->studentAttendanceService->getSectionHistoryForStudent($request->user()->id, $section);

        return view('student.attendance.show-section', $detail);
    }
}
