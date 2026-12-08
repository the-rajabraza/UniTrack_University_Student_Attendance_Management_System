<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Repositories\Contracts\AttendanceAuditRepositoryInterface;
use App\Repositories\Contracts\AttendanceRepositoryInterface;
use App\Repositories\Contracts\CourseRepositoryInterface;
use App\Repositories\Contracts\LeaveRequestRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Repositories\Contracts\SemesterRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Attendance\AttendanceCalculationService;
use Carbon\Carbon;

/**
 * Aggregates university-wide SQL KPIs, Chart.js datasets, recent immutable audits,
 * and top shortage sections for the Administrator Portal dashboard (zero N+1).
 */
final readonly class AdminDashboardService
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private CourseRepositoryInterface $courseRepository,
        private SectionRepositoryInterface $sectionRepository,
        private SemesterRepositoryInterface $semesterRepository,
        private AttendanceRepositoryInterface $attendanceRepository,
        private AttendanceAuditRepositoryInterface $auditRepository,
        private LeaveRequestRepositoryInterface $leaveRepository,
        private AttendanceCalculationService $calculationService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getDashboardData(): array
    {
        $currentSemester = $this->semesterRepository->getCurrent();
        $semesterId = $currentSemester?->id;

        $roleCounts = $this->userRepository->countActiveByRole();
        $activeCourses = $this->courseRepository->countActive();
        $activeSections = $this->sectionRepository->countActive($semesterId);
        $leaveCounts = $this->leaveRepository->countTabsForAdmin();
        $analytics = $this->attendanceRepository->getUniversityAnalytics($semesterId, 30);

        $counts = $analytics['status_counts'];
        $overallSummary = $this->calculationService->summarizeFromCounts(
            presentCount: $counts['present'],
            lateCount: $counts['late'],
            leaveCount: $counts['leave'],
            absentCount: $counts['absent'],
        );

        // Compute shortage cases and per-section watchlist in O(N) memory from single SQL query
        $shortageCasesCount = 0;
        $sectionStats = [];

        foreach ($analytics['enrollment_rows'] as $row) {
            $summary = $this->calculationService->summarizeFromCounts(
                presentCount: $row['present'],
                lateCount: $row['late'],
                leaveCount: $row['leave'],
                absentCount: $row['absent'],
            );

            $secId = $row['section_id'];
            if (! isset($sectionStats[$secId])) {
                $sectionStats[$secId] = [
                    'section_id' => $secId,
                    'course_code' => $row['course_code'],
                    'section_name' => $row['section_name'],
                    'teacher_name' => $row['teacher_name'],
                    'active_students' => 0,
                    'shortage_count' => 0,
                    'present' => 0,
                    'late' => 0,
                    'leave' => 0,
                    'absent' => 0,
                ];
            }

            $sectionStats[$secId]['active_students']++;
            $sectionStats[$secId]['present'] += $row['present'];
            $sectionStats[$secId]['late'] += $row['late'];
            $sectionStats[$secId]['leave'] += $row['leave'];
            $sectionStats[$secId]['absent'] += $row['absent'];

            if ($summary->isShortage) {
                $shortageCasesCount++;
                $sectionStats[$secId]['shortage_count']++;
            }
        }

        $topShortageSections = [];
        foreach ($sectionStats as $stat) {
            $secSummary = $this->calculationService->summarizeFromCounts(
                presentCount: $stat['present'],
                lateCount: $stat['late'],
                leaveCount: $stat['leave'],
                absentCount: $stat['absent'],
            );

            $topShortageSections[] = [
                'section_id' => $stat['section_id'],
                'course_code' => $stat['course_code'],
                'section_name' => $stat['section_name'],
                'teacher_name' => $stat['teacher_name'] ?? 'Unassigned',
                'active_students' => $stat['active_students'],
                'shortage_count' => $stat['shortage_count'],
                'avg_percentage' => $secSummary->percentage,
            ];
        }

        usort($topShortageSections, static function (array $a, array $b): int {
            $byShortage = $b['shortage_count'] <=> $a['shortage_count'];
            if ($byShortage !== 0) {
                return $byShortage;
            }

            return ($a['avg_percentage'] ?? 101.0) <=> ($b['avg_percentage'] ?? 101.0);
        });
        $topShortageSections = array_slice($topShortageSections, 0, 6);

        // Department bar chart dataset
        $threshold = (float) config('unitrack.shortage_threshold', 75.00);
        $deptLabels = [];
        $deptValues = [];
        $deptColors = [];

        foreach ($analytics['department_rows'] as $dept) {
            $deptSummary = $this->calculationService->summarizeFromCounts(
                presentCount: $dept['present'],
                lateCount: $dept['late'],
                leaveCount: $dept['leave'],
                absentCount: $dept['absent'],
            );
            $pct = $deptSummary->percentage ?? 0.0;
            $deptLabels[] = $dept['code'];
            $deptValues[] = $pct;
            $deptColors[] = $this->colorForPercentage($deptSummary->percentage, $threshold);
        }

        // 30-day attendance trend dataset
        $trendLabels = [];
        $trendValues = [];
        foreach ($analytics['trend_rows'] as $point) {
            $pointSummary = $this->calculationService->summarizeFromCounts(
                presentCount: $point['present'],
                lateCount: $point['late'],
                leaveCount: $point['leave'],
                absentCount: $point['absent'],
            );
            $trendLabels[] = Carbon::parse($point['date'])->format('M j');
            $trendValues[] = $pointSummary->percentage ?? 0.0;
        }

        $recentAudits = $this->auditRepository->paginateFiltered([], 8)->items();

        return [
            'currentSemester' => $currentSemester,
            'kpis' => [
                'active_students' => $roleCounts['students'],
                'active_teachers' => $roleCounts['teachers'],
                'active_courses' => $activeCourses,
                'active_sections' => $activeSections,
                'overall_summary' => $overallSummary,
                'shortage_cases' => $shortageCasesCount,
                'pending_leaves' => $leaveCounts['pending'],
            ],
            'topShortageSections' => $topShortageSections,
            'recentAudits' => $recentAudits,
            'charts' => [
                'trend' => [
                    'kind' => 'line',
                    'labels' => $trendLabels,
                    'values' => $trendValues,
                    'datasetLabel' => 'Daily Attendance %',
                    'threshold' => $threshold,
                ],
                'departments' => [
                    'kind' => 'bar',
                    'labels' => $deptLabels,
                    'values' => $deptValues,
                    'colors' => $deptColors,
                    'datasetLabel' => 'Department Attendance %',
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

    private function colorForPercentage(?float $percentage, float $threshold): string
    {
        if ($percentage === null) {
            return '#475569';
        }

        return match (true) {
            $percentage < $threshold => '#F43F5E',
            $percentage < ($threshold + 5.0) => '#F59E0B',
            default => '#10B981',
        };
    }
}
