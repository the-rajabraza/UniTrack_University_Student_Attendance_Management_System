<?php

declare(strict_types=1);

namespace App\Services\Academic;

use App\Exceptions\InvalidDomainTransitionException;
use App\Models\Course;
use App\Models\Department;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;
use App\Repositories\Contracts\CourseRepositoryInterface;
use App\Repositories\Contracts\DepartmentRepositoryInterface;
use App\Repositories\Contracts\EnrollmentRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Repositories\Contracts\SemesterRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Orchestrates semester Section offerings and active Teacher assignments.
 */
final readonly class SectionService
{
    public function __construct(
        private SectionRepositoryInterface $sectionRepository,
        private CourseRepositoryInterface $courseRepository,
        private SemesterRepositoryInterface $semesterRepository,
        private DepartmentRepositoryInterface $departmentRepository,
        private UserRepositoryInterface $userRepository,
        private EnrollmentRepositoryInterface $enrollmentRepository,
    ) {}

    /**
     * @param  array{search?: string|null, semester_id?: int|null, department_id?: int|null, teacher_id?: int|null, status?: string|null} $filters
     * @return LengthAwarePaginator<int, Section>
     */
    public function list(array $filters = []): LengthAwarePaginator
    {
        return $this->sectionRepository->paginateFiltered($filters);
    }

    /**
     * Gather lookup catalogs required by Section filter bars and create/edit forms.
     *
     * @return array{
     *     courses: Collection<int, Course>,
     *     semesters: Collection<int, Semester>,
     *     departments: Collection<int, Department>,
     *     teachers: Collection<int, User>
     * }
     */
    public function getFormCatalogs(): array
    {
        return [
            'courses' => $this->courseRepository->getActiveList(),
            'semesters' => $this->semesterRepository->getAllOrdered(),
            'departments' => $this->departmentRepository->getActiveList(),
            'teachers' => $this->userRepository->getActiveTeachers(),
        ];
    }

    public function loadDetail(Section $section): Section
    {
        return $this->sectionRepository->loadDetailRelations($section);
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function create(array $validated): Section
    {
        return DB::transaction(function () use ($validated): Section {
            $teacherId = ! empty($validated['teacher_id']) ? (int) $validated['teacher_id'] : null;

            if ($teacherId !== null && $this->userRepository->findActiveTeacherById($teacherId) === null) {
                throw new InvalidDomainTransitionException('Assigned instructor must be an active user with the Teacher role.');
            }

            return $this->sectionRepository->create([
                'course_id' => (int) $validated['course_id'],
                'semester_id' => (int) $validated['semester_id'],
                'teacher_id' => $teacherId,
                'name' => (string) $validated['name'],
                'room' => $validated['room'] ?? null,
                'capacity' => (int) $validated['capacity'],
                'schedule_summary' => $validated['schedule_summary'] ?? null,
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);
        });
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function update(Section $section, array $validated): Section
    {
        return DB::transaction(function () use ($section, $validated): Section {
            $teacherId = ! empty($validated['teacher_id']) ? (int) $validated['teacher_id'] : null;

            if ($teacherId !== null && $this->userRepository->findActiveTeacherById($teacherId) === null) {
                throw new InvalidDomainTransitionException('Assigned instructor must be an active user with the Teacher role.');
            }

            $activeEnrollmentsCount = $this->enrollmentRepository->countActiveForSection($section->id);
            $newCapacity = (int) $validated['capacity'];

            if ($newCapacity < $activeEnrollmentsCount) {
                throw new InvalidDomainTransitionException(
                    sprintf(
                        'Section capacity (%d) cannot be lower than the %d currently active enrolled student(s). Drop or complete enrollments first.',
                        $newCapacity,
                        $activeEnrollmentsCount,
                    ),
                );
            }

            return $this->sectionRepository->update($section, [
                'course_id' => (int) $validated['course_id'],
                'semester_id' => (int) $validated['semester_id'],
                'teacher_id' => $teacherId,
                'name' => (string) $validated['name'],
                'room' => $validated['room'] ?? null,
                'capacity' => (int) $validated['capacity'],
                'schedule_summary' => $validated['schedule_summary'] ?? null,
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);
        });
    }

    /**
     * Delete a section only when no enrollments, sessions, or leaves reference it.
     */
    public function delete(Section $section): void
    {
        if ($this->sectionRepository->hasDependentRecords($section)) {
            throw new InvalidDomainTransitionException(
                sprintf(
                    'Cannot delete section %s because students, class sessions, or leave requests are linked to it. Deactivate the section instead.',
                    $section->name,
                ),
            );
        }

        DB::transaction(function () use ($section): void {
            $this->sectionRepository->delete($section);
        });
    }
}
