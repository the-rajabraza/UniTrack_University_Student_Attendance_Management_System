<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Immutable audit event types recorded in `attendance_audits.action`.
 */
enum AttendanceAuditAction: string
{
    case Created = 'created';
    case Updated = 'updated';
    case AdminOverride = 'admin_override';
    case LeaveSynced = 'leave_synced';

    /**
     * Human-readable action label for audit timelines and exports.
     */
    public function label(): string
    {
        return match ($this) {
            self::Created => 'Initial Marking',
            self::Updated => 'Teacher Edit (24h Window)',
            self::AdminOverride => 'Admin Override',
            self::LeaveSynced => 'Approved Leave Sync',
        };
    }

    /**
     * Dark-theme semantic Tailwind utility classes for audit event pills.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Created => 'bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/30',
            self::Updated => 'bg-amber-500/15 text-amber-300 ring-1 ring-amber-500/30',
            self::AdminOverride => 'bg-rose-500/15 text-rose-300 ring-1 ring-rose-500/30',
            self::LeaveSynced => 'bg-sky-500/15 text-sky-300 ring-1 ring-sky-500/30',
        };
    }
}
