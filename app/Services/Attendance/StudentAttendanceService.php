<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\DTOs\Attendance\AttendanceSummaryData;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Section;
use App\Repositories\Contracts\AttendanceRepositoryInterface;
use App\Repositories\Contracts\EnrollmentRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Assembles N+1-free personal course attendance cards, shortage recovery hints,
 * and lecture-by-lecture session histories for authenticated Students.
 */
final readonly class StudentAttendanceService
{
    public function __construct(
        private EnrollmentRepositoryInterface $enrollmentRepository,
        private SectionRepositoryInterface $sectionRepository,
        private AttendanceRepositoryInterface $attendanceRepository,
        private AttendanceCalculationService $calculationService,
    ) {}

    /**
     * Gather all active course enrollments and SQL-aggregated attendance standings for a student.
     *
     * @return array{
     *     enrollments: Collection<int, Enrollment>,
     *     summaries: array<int, AttendanceSummaryData>,
     *     overallSummary: AttendanceSummaryData,
     *     shortageCoursesCount: int
     * }
     */
    public function getOverviewForStudent(int $studentId): array
    {
        $enrollments = $this->enrollmentRepository->getActiveForStudent($studentId);
        $sectionIds = $enrollments->pluck('section_id')->map(static fn (mixed $id): int => (int) $id)->all();
        $summaries = $this->calculationService->summarizeSectionsForStudent($studentId, $sectionIds);

        $totalPresent = 0;
        $totalLate = 0;
        $totalLeave = 0;
        $totalAbsent = 0;
        $shortageCoursesCount = 0;

        foreach ($summaries as $summary) {
            $totalPresent += $summary->presentCount;
            $totalLate += $summary->lateCount;
            $totalLeave += $summary->leaveCount;
            $totalAbsent += $summary->absentCount;

            if ($summary->isShortage) {
                $shortageCoursesCount++;
            }
        }

        return [
            'enrollments' => $enrollments,
            'summaries' => $summaries,
            'overallSummary' => $this->calculationService->summarizeFromCounts(
                presentCount: $totalPresent,
                lateCount: $totalLate,
                leaveCount: $totalLeave,
                absentCount: $totalAbsent,
            ),
            'shortageCoursesCount' => $shortageCoursesCount,
        ];
    }

    /**
     * Load detailed course standing and date-by-date lecture attendance history for one section.
     *
     * @return array{
     *     section: Section,
     *     summary: AttendanceSummaryData,
     *     sessions: Collection<int, ClassSession>
     * }
     */
    public function getSectionHistoryForStudent(int $studentId, Section $section): array
    {
        $loadedSection = $this->sectionRepository->loadDetailRelations($section);

        return [
            'section' => $loadedSection,
            'summary' => $this->calculationService->summarizeStudentSection($studentId, $loadedSection->id),
            'sessions' => $this->attendanceRepository->getStudentHistoryForSection($studentId, $loadedSection->id),
        ];
    }
}
