<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\DTOs\Attendance\AttendanceSummaryData;
use App\DTOs\Report\ReportFilterData;
use App\Models\User;
use App\Repositories\Contracts\AttendanceRepositoryInterface;
use App\Repositories\Contracts\CourseRepositoryInterface;
use App\Repositories\Contracts\DepartmentRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Repositories\Contracts\SemesterRepositoryInterface;
use App\Services\Attendance\AttendanceCalculationService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

/**
 * Generates role-scoped, multi-filter attendance summary reports and `< 75.00%`
 * shortage watchlists backed by grouped SQL aggregations and allowlisted sorting.
 */
final readonly class AttendanceReportService
{
    public function __construct(
        private AttendanceRepositoryInterface $attendanceRepository,
        private AttendanceCalculationService $calculationService,
        private SemesterRepositoryInterface $semesterRepository,
        private DepartmentRepositoryInterface $departmentRepository,
        private CourseRepositoryInterface $courseRepository,
        private SectionRepositoryInterface $sectionRepository,
    ) {}

    /**
     * Build paginated multi-criteria attendance summary report strictly scoped to `$actor`.
     *
     * @return array{
     *     rows: LengthAwarePaginator<int, array<string, mixed>>,
     *     metrics: array{total_records: int, shortage_count: int, good_standing_count: int, average_percentage: float|null},
     *     catalogs: array<string, mixed>,
     *     filter: ReportFilterData
     * }
     */
    public function getAttendanceSummaryReport(ReportFilterData $filter, User $actor, int $perPage = 20): array
    {
        $allRows = $this->resolveEnrichedRows($filter, $actor);

        return [
            'rows' => $this->paginateRows($allRows, $perPage),
            'metrics' => $this->computeAggregateMetrics($allRows),
            'catalogs' => $this->getFilterCatalogs($actor),
            'filter' => $filter,
        ];
    }

    /**
     * Build dedicated Below-75% Shortage Watchlist sorted lowest percentage first.
     *
     * @return array{
     *     rows: LengthAwarePaginator<int, array<string, mixed>>,
     *     metrics: array{total_records: int, shortage_count: int, good_standing_count: int, average_percentage: float|null},
     *     catalogs: array<string, mixed>,
     *     filter: ReportFilterData
     * }
     */
    public function getShortageList(ReportFilterData $filter, User $actor, int $perPage = 20): array
    {
        $shortageFilter = $filter->forShortageWatchlist();
        $allRows = $this->resolveEnrichedRows($shortageFilter, $actor);

        return [
            'rows' => $this->paginateRows($allRows, $perPage),
            'metrics' => $this->computeAggregateMetrics($allRows),
            'catalogs' => $this->getFilterCatalogs($actor),
            'filter' => $shortageFilter,
        ];
    }

    /**
     * Retrieve full unpaginated role-scoped dataset and human-readable filter summary for CSV/PDF export.
     *
     * @return array{
     *     rows: list<array<string, mixed>>,
     *     metrics: array{total_records: int, shortage_count: int, good_standing_count: int, average_percentage: float|null},
     *     filterSummary: string
     * }
     */
    public function getExportDataset(ReportFilterData $filter, User $actor): array
    {
        $rows = $this->resolveEnrichedRows($filter, $actor);

        return [
            'rows' => $rows,
            'metrics' => $this->computeAggregateMetrics($rows),
            'filterSummary' => $this->describeFilters($filter, $actor),
        ];
    }

    /**
     * Fetch role-appropriate dropdown catalogs for the report filter bar.
     *
     * @return array<string, mixed>
     */
    private function getFilterCatalogs(User $actor): array
    {
        $semesters = $this->semesterRepository->getAllOrdered();

        if ($actor->isTeacher()) {
            $teacherSections = $this->sectionRepository->getAssignedToTeacher($actor->id);

            return [
                'semesters' => $semesters,
                'departments' => $teacherSections->pluck('course.department')->filter()->unique('id')->values(),
                'courses' => $teacherSections->pluck('course')->filter()->unique('id')->values(),
                'sections' => $teacherSections,
            ];
        }

        return [
            'semesters' => $semesters,
            'departments' => $this->departmentRepository->getActiveList(),
            'courses' => $this->courseRepository->getActiveList(),
            'sections' => $this->sectionRepository->getAllWithCourse(),
        ];
    }

    /**
     * Enforce server-side role scoping, compute `AttendanceSummaryData`, filter shortage-only,
     * and sort strictly by allowlisted columns.
     *
     * @return list<array<string, mixed>>
     */
    private function resolveEnrichedRows(ReportFilterData $filter, User $actor): array
    {
        $forcedTeacherId = $actor->isTeacher() ? $actor->id : null;
        $forcedStudentId = $actor->isStudent() ? $actor->id : null;

        $rawRows = $this->attendanceRepository->getFilteredSummaryRows(
            filter: $filter,
            forcedTeacherId: $forcedTeacherId,
            forcedStudentId: $forcedStudentId,
        );

        $enriched = [];

        foreach ($rawRows as $row) {
            /** @var AttendanceSummaryData $summary */
            $summary = $this->calculationService->summarizeFromCounts(
                presentCount: $row['present'],
                lateCount: $row['late'],
                leaveCount: $row['leave'],
                absentCount: $row['absent'],
            );

            if ($filter->shortageOnly && (! $summary->isShortage || $summary->totalSessions === 0)) {
                continue;
            }

            $enriched[] = [
                ...$row,
                'summary' => $summary,
                'percentage' => $summary->percentage,
                'is_shortage' => $summary->isShortage,
                'classes_needed_to_recover' => $summary->classesNeededToRecover,
                'safe_absence_buffer' => $summary->safeAbsenceBuffer,
                'credited_count' => $summary->creditedCount,
            ];
        }

        $direction = $filter->sortDirection === 'desc' ? -1 : 1;
        $sortBy = $filter->sortBy;

        usort($enriched, static function (array $a, array $b) use ($sortBy, $direction): int {
            $comparison = match ($sortBy) {
                'student_name' => strcasecmp((string) $a['student_name'], (string) $b['student_name']),
                'roll_number' => strcasecmp((string) $a['roll_number'], (string) $b['roll_number']),
                'course_code' => strcasecmp((string) $a['course_code'], (string) $b['course_code']),
                'total_sessions' => ((int) $a['total']) <=> ((int) $b['total']),
                'absent_count' => ((int) $a['absent']) <=> ((int) $b['absent']),
                default => ($a['percentage'] ?? 999.0) <=> ($b['percentage'] ?? 999.0),
            };

            if ($comparison !== 0) {
                return $comparison * $direction;
            }

            return strcasecmp((string) $a['student_name'], (string) $b['student_name']);
        });

        return $enriched;
    }

    /**
     * @param  list<array<string, mixed>>                                                                               $rows
     * @return array{total_records: int, shortage_count: int, good_standing_count: int, average_percentage: float|null}
     */
    private function computeAggregateMetrics(array $rows): array
    {
        $shortageCount = 0;
        $goodStandingCount = 0;
        $percentageSum = 0.0;
        $countedForAvg = 0;

        foreach ($rows as $row) {
            if ($row['percentage'] !== null) {
                $percentageSum += (float) $row['percentage'];
                $countedForAvg++;

                if ($row['is_shortage']) {
                    $shortageCount++;
                } else {
                    $goodStandingCount++;
                }
            }
        }

        return [
            'total_records' => count($rows),
            'shortage_count' => $shortageCount,
            'good_standing_count' => $goodStandingCount,
            'average_percentage' => $countedForAvg > 0 ? round($percentageSum / $countedForAvg, 2) : null,
        ];
    }

    /**
     * @param  list<array<string, mixed>>                      $rows
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginateRows(array $rows, int $perPage): LengthAwarePaginator
    {
        $boundedPerPage = max(1, min($perPage, (int) config('unitrack.pagination.max_per_page', 100)));
        $currentPage = Paginator::resolveCurrentPage();
        $slice = array_slice($rows, ($currentPage - 1) * $boundedPerPage, $boundedPerPage);

        return (new LengthAwarePaginator(
            items: $slice,
            total: count($rows),
            perPage: $boundedPerPage,
            currentPage: $currentPage,
            options: ['path' => Paginator::resolveCurrentPath()],
        ))->withQueryString();
    }

    private function describeFilters(ReportFilterData $filter, User $actor): string
    {
        $parts = [];

        if ($actor->isTeacher()) {
            $parts[] = 'Scope: Assigned Sections (' . $actor->name . ')';
        } elseif ($actor->isStudent()) {
            $parts[] = 'Scope: Personal Record (' . $actor->primaryIdentifier() . ')';
        } else {
            $parts[] = 'Scope: University-Wide';
        }

        if ($filter->dateFrom !== null || $filter->dateTo !== null) {
            $parts[] = sprintf('Dates: %s to %s', $filter->dateFrom ?? 'Start', $filter->dateTo ?? 'Present');
        }

        if ($filter->shortageOnly) {
            $parts[] = sprintf('Filter: Below %.2f%% Only', (float) config('unitrack.shortage_threshold', 75.00));
        }

        if ($filter->search !== null && $filter->search !== '') {
            $parts[] = 'Search: "' . $filter->search . '"';
        }

        return implode(' | ', $parts);
    }
}
