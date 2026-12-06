<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Persistence contract for student section enrollments.
 */
interface EnrollmentRepositoryInterface
{
    /**
     * Retrieve the full enrollment roster for a section with student and department loaded.
     *
     * @return Collection<int, Enrollment>
     */
    public function getRosterForSection(int $sectionId): Collection;

    /**
     * Retrieve only active enrollments for a section ordered alphabetically by student name.
     *
     * @return Collection<int, Enrollment>
     */
    public function getActiveRosterForSection(int $sectionId): Collection;

    /**
     * Return all active enrolled student IDs for a section (for strict attendance marking validation).
     *
     * @return list<int>
     */
    public function getActiveStudentIdsForSection(int $sectionId): array;

    /**
     * Retrieve active section enrollments for a student with course, department, semester, and teacher loaded.
     *
     * @return Collection<int, Enrollment>
     */
    public function getActiveForStudent(int $studentId, ?int $semesterId = null): Collection;

    /**
     * Count currently active enrollments in a section (for capacity checks).
     */
    public function countActiveForSection(int $sectionId): int;

    /**
     * Locate a specific student's enrollment row in a section if present.
     */
    public function findBySectionAndStudent(int $sectionId, int $studentId): ?Enrollment;

    /**
     * Return student IDs from the provided list that already have an enrollment row in the section.
     *
     * @param  list<int> $studentIds
     * @return list<int>
     */
    public function getExistingStudentIdsForSection(int $sectionId, array $studentIds): array;

    /**
     * @param array<string, mixed> $attributes
     */
    public function create(array $attributes): Enrollment;

    /**
     * Bulk-insert multiple enrollment rows inside an active DB transaction.
     *
     * @param list<array<string, mixed>> $rows
     */
    public function bulkInsert(array $rows): void;

    public function updateStatus(Enrollment $enrollment, EnrollmentStatus $status): Enrollment;

    /**
     * Retrieve active enrollments with eager-loaded students for shortage alert evaluation.
     *
     * @param  list<int>                   $studentIds
     * @return Collection<int, Enrollment>
     */
    public function getActiveBySectionAndStudents(int $sectionId, array $studentIds): Collection;

    /**
     * Update or clear the shortage alert cooldown timestamp on an enrollment.
     */
    public function updateShortageNotifiedAt(Enrollment $enrollment, ?CarbonInterface $notifiedAt): Enrollment;
}
