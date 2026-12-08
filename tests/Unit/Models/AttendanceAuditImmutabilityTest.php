<?php

declare(strict_types=1);

use App\Models\AttendanceAudit;
use App\Repositories\Contracts\AttendanceAuditRepositoryInterface;

it('enforces append-only metadata and exposes zero update or delete contract methods on AttendanceAuditRepository', function (): void {
    expect(AttendanceAudit::UPDATED_AT)->toBeNull();

    $reflection = new ReflectionClass(AttendanceAuditRepositoryInterface::class);
    $methodNames = array_map(
        static fn (ReflectionMethod $method): string => $method->getName(),
        $reflection->getMethods(),
    );

    expect($methodNames)->toContain('record', 'recordMany', 'paginateFiltered', 'getRecentForSession')
        ->and($methodNames)->not->toContain('update', 'delete', 'destroy', 'truncate');
});
