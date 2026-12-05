<?php

declare(strict_types=1);

namespace App\Services\Academic;

use App\Enums\EnrollmentStatus;
use App\Exceptions\DuplicateEnrollmentException;
use App\Exceptions\InvalidDomainTransitionException;
use App\Exceptions\SectionCapacityExceededException;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\User;
use App\Repositories\Contracts\EnrollmentRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Manages single and atomic bulk student enrollments, capacity limits, duplicate
 * protection, and non-destructive enrollment status transitions (`active`, `dropped`, `completed`).
 */
final readonly class EnrollmentService
{
    public function __construct(
        private EnrollmentRepositoryInterface $enrollmentRepository,
        private UserRepositoryInterface $userRepository,
    ) {}

    /**
     * @return Collection<int, Enrollment>
     */
    public function getRoster(Section $section): Collection
    {
        return $this->enrollmentRepository->getRosterForSection($section->id);
    }

    /**
     * Retrieve active students eligible to enroll in this section.
     *
     * @return Collection<int, User>
     */
    public function getAvailableStudents(Section $section, ?string $search = null): Collection
    {
        return $this->userRepository->getActiveStudentsNotEnrolledIn($section->id, $search);
    }

    /**
     * Atomically enroll one or multiple active students into a section while
     * enforcing seat capacity and rejecting duplicate enrollments.
     *
     * @param  list<int>                          $studentIds
     * @return array{enrolled: int, skipped: int}
     */
    public function enrollStudents(Section $section, array $studentIds): array
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $studentIds)));

        if ($uniqueIds === []) {
            throw new InvalidDomainTransitionException('Select at least one active student to enroll.');
        }

        return DB::transaction(function () use ($section, $uniqueIds): array {
            $validStudents = $this->userRepository->findActiveStudentsByIds($uniqueIds);

            if ($validStudents->count() !== count($uniqueIds)) {
                throw new InvalidDomainTransitionException('Every selected user must be an active Student account.');
            }

            $existingIds = $this->enrollmentRepository->getExistingStudentIdsForSection($section->id, $uniqueIds);
            $newStudentIds = array_values(array_diff($uniqueIds, $existingIds));

            if ($newStudentIds === []) {
                $firstStudent = $validStudents->first();
                throw DuplicateEnrollmentException::forStudentInSection(
                    $firstStudent?->primaryIdentifier() ?? 'selected student',
                    $section->name,
                );
            }

            $activeCount = $this->enrollmentRepository->countActiveForSection($section->id);
            if (($activeCount + count($newStudentIds)) > $section->capacity) {
                throw SectionCapacityExceededException::forSection($section->name, $section->capacity);
            }

            $timestamp = now()->toDateTimeString();
            $rows = [];

            foreach ($newStudentIds as $studentId) {
                $rows[] = [
                    'section_id' => $section->id,
                    'student_id' => $studentId,
                    'status' => EnrollmentStatus::Active->value,
                    'enrolled_at' => $timestamp,
                    'last_shortage_notified_at' => null,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }

            $this->enrollmentRepository->bulkInsert($rows);

            return [
                'enrolled' => count($newStudentIds),
                'skipped' => count($existingIds),
            ];
        });
    }

    /**
     * Transition an existing enrollment status without deleting historical attendance data.
     */
    public function updateStatus(Enrollment $enrollment, EnrollmentStatus $newStatus): Enrollment
    {
        return DB::transaction(function () use ($enrollment, $newStatus): Enrollment {
            if ($newStatus === EnrollmentStatus::Active && $enrollment->status !== EnrollmentStatus::Active) {
                $enrollment->loadMissing('section');
                $activeCount = $this->enrollmentRepository->countActiveForSection($enrollment->section_id);

                if (($activeCount + 1) > $enrollment->section->capacity) {
                    throw SectionCapacityExceededException::forSection(
                        $enrollment->section->name,
                        $enrollment->section->capacity,
                    );
                }
            }

            return $this->enrollmentRepository->updateStatus($enrollment, $newStatus);
        });
    }
}
