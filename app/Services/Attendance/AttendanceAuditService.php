<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\Enums\AttendanceAuditAction;
use App\Models\AttendanceAudit;
use App\Models\Section;
use App\Repositories\Contracts\AttendanceAuditRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Read-only query service for inspecting the immutable `attendance_audits` ledger,
 * enforcing strict section ownership scoping when queried by a Teacher.
 */
final readonly class AttendanceAuditService
{
    public function __construct(
        private AttendanceAuditRepositoryInterface $auditRepository,
        private SectionRepositoryInterface $sectionRepository,
    ) {}

    /**
     * Paginate global audit records for an Administrator.
     *
     * @param array<string, mixed> $filters
     * @return array{
     *     audits: LengthAwarePaginator<int, AttendanceAudit>,
     *     sections: Collection<int, Section>,
     *     actions: list<AttendanceAuditAction>
     * }
     */
    public function listForAdmin(array $filters = []): array
    {
        return [
            'audits' => $this->auditRepository->paginateFiltered($filters),
            'sections' => $this->sectionRepository->getAllWithCourse(),
            'actions' => AttendanceAuditAction::cases(),
        ];
    }

    /**
     * Paginate audit records strictly scoped to sections taught by `$teacherId`.
     *
     * @param array<string, mixed> $filters
     * @return array{
     *     audits: LengthAwarePaginator<int, AttendanceAudit>,
     *     sections: Collection<int, Section>,
     *     actions: list<AttendanceAuditAction>
     * }
     */
    public function listForTeacher(int $teacherId, array $filters = []): array
    {
        $teacherSections = $this->sectionRepository->getAssignedToTeacher($teacherId);
        $allowedSectionIds = $teacherSections->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $requestedSectionId = isset($filters['section_id']) && $filters['section_id'] !== null
            ? (int) $filters['section_id']
            : null;

        if ($requestedSectionId !== null && ! in_array($requestedSectionId, $allowedSectionIds, true)) {
            $requestedSectionId = null;
        }

        $scopedFilters = [
            ...$filters,
            'teacher_id' => $teacherId,
            'section_id' => $requestedSectionId,
        ];

        return [
            'audits' => $this->auditRepository->paginateFiltered($scopedFilters),
            'sections' => $teacherSections,
            'actions' => AttendanceAuditAction::cases(),
        ];
    }
}
