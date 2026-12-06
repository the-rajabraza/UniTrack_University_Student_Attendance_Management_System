<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\DTOs\Attendance\AttendanceSummaryData;
use App\Repositories\Contracts\AttendanceRepositoryInterface;

/**
 * Single authoritative engine for UniTrack attendance percentages, 75.00% shortage
 * evaluation, consecutive recovery classes math, and safe absence buffers.
 *
 * Formulas strictly follow `docs/architecture/database-schema.md §3`:
 * - Credited sessions `C` sum `Present` + (configurable `Late`) + (configurable `Leave`).
 * - `T = 0` yields `percentage = null`, `isShortage = false`.
 * - `T > 0` yields `percentage = round((C / T) * 100, 2)` and `isShortage = percentage < threshold`.
 * - Recovery classes `x = max(0, ceil(((threshold * T) - (100 * C)) / (100 - threshold)))`
 *   (which reduces identically to `max(0, ceil(3T - 4C))` at `threshold = 75.00%`).
 * - Safe absence buffer `b = max(0, floor(((100 * C) - (threshold * T)) / threshold))`
 *   (which reduces identically to `max(0, floor((4C - 3T) / 3))` at `threshold = 75.00%`).
 */
final readonly class AttendanceCalculationService
{
    public function __construct(
        private AttendanceRepositoryInterface $attendanceRepository,
    ) {}

    /**
     * Compute deterministic attendance metrics from raw status counts without DB I/O.
     */
    public function summarizeFromCounts(
        int $presentCount,
        int $lateCount,
        int $leaveCount,
        int $absentCount,
        ?float $customThreshold = null,
    ): AttendanceSummaryData {
        $present = max(0, $presentCount);
        $late = max(0, $lateCount);
        $leave = max(0, $leaveCount);
        $absent = max(0, $absentCount);

        $totalSessions = $present + $late + $leave + $absent;
        $threshold = $customThreshold ?? (float) config('unitrack.shortage_threshold', 75.00);

        $lateCounts = (bool) config('unitrack.late_counts_as_present', true);
        $leaveCounts = (bool) config('unitrack.approved_leave_counts_as_present', true);

        $creditedCount = $present
            + ($lateCounts ? $late : 0)
            + ($leaveCounts ? $leave : 0);

        if ($totalSessions === 0) {
            return new AttendanceSummaryData(
                totalSessions: 0,
                presentCount: 0,
                lateCount: 0,
                leaveCount: 0,
                absentCount: 0,
                creditedCount: 0,
                percentage: null,
                threshold: $threshold,
                isShortage: false,
                classesNeededToRecover: 0,
                safeAbsenceBuffer: 0,
            );
        }

        $percentage = round(($creditedCount / $totalSessions) * 100.0, 2);
        $isShortage = $percentage < $threshold;

        $classesNeededToRecover = 0;
        $safeAbsenceBuffer = 0;

        if ($isShortage && $threshold < 100.0) {
            $rawNeeded = (($threshold * $totalSessions) - (100.0 * $creditedCount)) / (100.0 - $threshold);
            $classesNeededToRecover = max(0, (int) ceil(round($rawNeeded, 8)));
        } elseif (! $isShortage && $threshold > 0.0) {
            $rawBuffer = ((100.0 * $creditedCount) - ($threshold * $totalSessions)) / $threshold;
            $safeAbsenceBuffer = max(0, (int) floor(round($rawBuffer, 8)));
        }

        return new AttendanceSummaryData(
            totalSessions: $totalSessions,
            presentCount: $present,
            lateCount: $late,
            leaveCount: $leave,
            absentCount: $absent,
            creditedCount: $creditedCount,
            percentage: $percentage,
            threshold: $threshold,
            isShortage: $isShortage,
            classesNeededToRecover: $classesNeededToRecover,
            safeAbsenceBuffer: $safeAbsenceBuffer,
        );
    }

    /**
     * Summarize a single student's attendance standing within one section via SQL aggregation.
     */
    public function summarizeStudentSection(int $studentId, int $sectionId): AttendanceSummaryData
    {
        $counts = $this->attendanceRepository->getStudentSectionCounts($studentId, $sectionId);

        return $this->summarizeFromCounts(
            presentCount: $counts['present'],
            lateCount: $counts['late'],
            leaveCount: $counts['leave'],
            absentCount: $counts['absent'],
        );
    }

    /**
     * Batch-compute attendance summaries for a student across multiple enrolled sections
     * in a single grouped SQL query (zero N+1 queries).
     *
     * @param  list<int>                         $sectionIds
     * @return array<int, AttendanceSummaryData> Keyed by `section_id`.
     */
    public function summarizeSectionsForStudent(int $studentId, array $sectionIds): array
    {
        if ($sectionIds === []) {
            return [];
        }

        $groupedCounts = $this->attendanceRepository->getGroupedCountsForStudent($studentId, $sectionIds);
        $summaries = [];

        foreach ($sectionIds as $sectionId) {
            $counts = $groupedCounts[$sectionId] ?? [
                'present' => 0,
                'late' => 0,
                'leave' => 0,
                'absent' => 0,
            ];

            $summaries[$sectionId] = $this->summarizeFromCounts(
                presentCount: $counts['present'],
                lateCount: $counts['late'],
                leaveCount: $counts['leave'],
                absentCount: $counts['absent'],
            );
        }

        return $summaries;
    }

    /**
     * Batch-compute attendance summaries for all students in a section in one grouped SQL query.
     *
     * @param  list<int>                         $studentIds
     * @return array<int, AttendanceSummaryData> Keyed by `student_id`.
     */
    public function summarizeStudentsInSection(int $sectionId, array $studentIds): array
    {
        if ($studentIds === []) {
            return [];
        }

        $groupedCounts = $this->attendanceRepository->getGroupedCountsForSection($sectionId);
        $summaries = [];

        foreach ($studentIds as $studentId) {
            $counts = $groupedCounts[$studentId] ?? [
                'present' => 0,
                'late' => 0,
                'leave' => 0,
                'absent' => 0,
            ];

            $summaries[$studentId] = $this->summarizeFromCounts(
                presentCount: $counts['present'],
                lateCount: $counts['late'],
                leaveCount: $counts['leave'],
                absentCount: $counts['absent'],
            );
        }

        return $summaries;
    }
}
