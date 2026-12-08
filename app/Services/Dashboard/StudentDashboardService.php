<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Repositories\Contracts\AttendanceRepositoryInterface;
use App\Repositories\Contracts\LeaveRequestRepositoryInterface;
use App\Services\Attendance\StudentAttendanceService;

/**
 * Aggregates Student-scoped KPIs, per-course attendance standings, `< 75.00%`
 * shortage recovery warnings, Chart.js course chart data, and recent lecture activity.
 */
final readonly class StudentDashboardService
{
    public function __construct(
        private StudentAttendanceService $studentAttendanceService,
        private LeaveRequestRepositoryInterface $leaveRepository,
        private AttendanceRepositoryInterface $attendanceRepository,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getDashboardData(int $studentId): array
    {
        $overview = $this->studentAttendanceService->getOverviewForStudent($studentId);
        $leaveCounts = $this->leaveRepository->countByStatusForStudent($studentId);
        $recentActivity = $this->attendanceRepository->getRecentForStudent($studentId, 8);

        $threshold = (float) config('unitrack.shortage_threshold', 75.00);
        $shortageCourses = [];
        $chartLabels = [];
        $chartValues = [];
        $chartColors = [];

        foreach ($overview['enrollments'] as $enrollment) {
            $section = $enrollment->section;
            $summary = $overview['summaries'][$section->id] ?? null;

            $chartLabels[] = $section->course->code;
            $chartValues[] = $summary?->percentage ?? 0.0;
            $chartColors[] = match (true) {
                $summary === null || $summary->percentage === null => '#475569',
                $summary->percentage < $threshold => '#F43F5E',
                $summary->percentage < ($threshold + 5.0) => '#F59E0B',
                default => '#10B981',
            };

            if ($summary !== null && $summary->isShortage) {
                $shortageCourses[] = [
                    'section' => $section,
                    'summary' => $summary,
                ];
            }
        }

        return [
            'enrollments' => $overview['enrollments'],
            'summaries' => $overview['summaries'],
            'overallSummary' => $overview['overallSummary'],
            'shortageCoursesCount' => $overview['shortageCoursesCount'],
            'shortageCourses' => $shortageCourses,
            'leaveCounts' => $leaveCounts,
            'recentActivity' => $recentActivity,
            'charts' => [
                'courses' => [
                    'kind' => 'bar',
                    'labels' => $chartLabels,
                    'values' => $chartValues,
                    'colors' => $chartColors,
                    'datasetLabel' => 'Course Attendance %',
                    'threshold' => $threshold,
                ],
            ],
        ];
    }
}
