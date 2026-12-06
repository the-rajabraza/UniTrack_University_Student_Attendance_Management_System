<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\AttendanceAudit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Append-only persistence contract for immutable attendance audit logs (`attendance_audits`).
 *
 * Notice there are intentionally NO `update()` or `delete()` methods on this contract.
 */
interface AttendanceAuditRepositoryInterface
{
    /**
     * Append a single immutable audit event row.
     *
     * @param array<string, mixed> $attributes
     */
    public function record(array $attributes): AttendanceAudit;

    /**
     * Bulk-append multiple immutable audit event rows inside an active DB transaction.
     *
     * @param list<array<string, mixed>> $rows
     */
    public function recordMany(array $rows): void;

    /**
     * Paginate audit ledger entries filtered by role scope, section, action, search query, and date bounds.
     *
     * @param  array{
     *     teacher_id?: int|null,
     *     section_id?: int|null,
     *     action?: string|null,
     *     search?: string|null,
     *     date_from?: string|null,
     *     date_to?: string|null
     * } $filters
     * @return LengthAwarePaginator<int, AttendanceAudit>
     */
    public function paginateFiltered(array $filters = [], ?int $perPage = null): LengthAwarePaginator;

    /**
     * Retrieve the most recent audit entries for a specific class session.
     *
     * @return Collection<int, AttendanceAudit>
     */
    public function getRecentForSession(int $classSessionId, int $limit = 50): Collection;
}
