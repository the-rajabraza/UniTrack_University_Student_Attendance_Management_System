<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Repositories\Contracts\AttendanceRepositoryInterface;
use App\Repositories\Contracts\ClassSessionRepositoryInterface;
use App\Repositories\Contracts\LeaveRequestRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Repositories\Contracts\SemesterRepositoryInterface;
use App\Services\Attendance\AttendanceCalculationService;

/**
 * Aggregates Teacher-scoped KPIs, quick-marking section shortcuts, Chart.js datasets,
 * recent session edit-window states, and at-risk students (`< 75.00%`).
 */
final readonly class TeacherDashboardService
{
    public function __construct(
        private SectionRepositoryInterface $sectionRepository,
        private SemesterRepositoryInterface $semesterRepository,
        private ClassSessionRepositoryInterface $classSessionRepository,
        private AttendanceRepositoryInterface $attendanceRepository,
        private LeaveRequestRepositoryInterface $leaveRepository,
        private AttendanceCalculationService $calculationService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getDashboardData(int $teacherId): array
    {
        $currentSemester = $this->semesterRepository->getCurrent();
        $semesterId = $currentSemester?->id;

        $assignedSections = $this->sectionRepository->getAssignedToTeacher($teacherId, $semesterId);
        $recentSessions = $this->classSessionRepository->getRecentForTeacher($teacherId, $semesterId, 6);
        $leaveCounts = $this->leaveRepository->countTabsForTeacher($teacherId);
        $analytics = $this->attendanceRepository->getTeacherAnalytics($teacherId, $semesterId);

        $counts = $analytics['status_counts'];
        $overallSummary = $this->calculationService->summarizeFromCounts(
            presentCount: $counts['present'],
            lateCount: $counts['late'],
            leaveCount: $counts['leave'],
            absentCount: $counts['absent'],
        );

        $totalEnrolled = (int) $assignedSections->sum('active_enrollments_count');
        $sessionsHeld = (int) $assignedSections->sum('marked_sessions_count');
        $threshold = (float) config('unitrack.shortage_threshold', 75.00);

        // Section comparison bar chart dataset
        $sectionLabels = [];
        $sectionValues = [];
        $sectionColors = [];
        foreach ($analytics['section_rows'] as $sec) {
            $secSummary = $this->calculationService->summarizeFromCounts(
                presentCount: $sec['present'],
                lateCount: $sec['late'],
                leaveCount: $sec['leave'],
                absentCount: $sec['absent'],
            );
            $sectionLabels[] = $sec['course_code'] . ' · ' . $sec['section_name'];
            $sectionValues[] = $secSummary->percentage ?? 0.0;
            $sectionColors[] = match (true) {
                $secSummary->percentage === null => '#475569',
                $secSummary->percentage < $threshold => '#F43F5E',
                $secSummary->percentage < ($threshold + 5.0) => '#F59E0B',
                default => '#10B981',
            };
        }

        // At-risk student watchlist across assigned sections
        $atRiskStudents = [];
        foreach ($analytics['enrollment_rows'] as $row) {
            $summary = $this->calculationService->summarizeFromCounts(
                presentCount: $row['present'],
                lateCount: $row['late'],
                leaveCount: $row['leave'],
                absentCount: $row['absent'],
            );

            if ($summary->isShortage) {
                $atRiskStudents[] = [
                    'section_id' => $row['section_id'],
                    'course_code' => $row['course_code'],
                    'section_name' => $row['section_name'],
                    'student_name' => $row['student_name'],
                    'roll_number' => $row['roll_number'],
                    'summary' => $summary,
                ];
            }
        }

        usort($atRiskStudents, static fn (array $a, array $b): int => ($a['summary']->percentage ?? 0.0) <=> ($b['summary']->percentage ?? 0.0));

        return [
            'currentSemester' => $currentSemester,
            'assignedSections' => $assignedSections,
            'recentSessions' => $recentSessions,
            'atRiskStudents' => array_slice($atRiskStudents, 0, 8),
            'kpis' => [
                'assigned_sections' => $assignedSections->count(),
                'enrolled_students' => $totalEnrolled,
                'sessions_held' => $sessionsHeld,
                'overall_summary' => $overallSummary,
                'pending_leaves' => $leaveCounts['pending'],
                'shortage_students' => count($atRiskStudents),
            ],
            'charts' => [
                'sections' => [
                    'kind' => 'bar',
                    'labels' => $sectionLabels,
                    'values' => $sectionValues,
                    'colors' => $sectionColors,
                    'datasetLabel' => 'Section Attendance %',
                    'threshold' => $threshold,
                ],
                'distribution' => [
                    'kind' => 'doughnut',
                    'labels' => ['Present', 'Late', 'Excused Leave', 'Absent'],
                    'values' => [$counts['present'], $counts['late'], $counts['leave'], $counts['absent']],
                    'colors' => ['#10B981', '#F59E0B', '#38BDF8', '#F43F5E'],
                ],
            ],
        ];
    }
}
