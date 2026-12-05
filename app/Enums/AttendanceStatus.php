<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Per-session student attendance status values stored in `attendances.status`.
 */
enum AttendanceStatus: string
{
    case Present = 'present';
    case Absent = 'absent';
    case Late = 'late';
    case Leave = 'leave';

    /**
     * Full display label for tables, legends, and exports.
     */
    public function label(): string
    {
        return match ($this) {
            self::Present => 'Present',
            self::Absent => 'Absent',
            self::Late => 'Late',
            self::Leave => 'Leave',
        };
    }

    /**
     * Compact 1–2 character code for mobile touch-segmented controls (< 640px).
     */
    public function shortCode(): string
    {
        return match ($this) {
            self::Present => 'P',
            self::Absent => 'A',
            self::Late => 'L',
            self::Leave => 'LV',
        };
    }

    /**
     * Determine whether this status credits toward the 75% attendance requirement.
     *
     * Respects `config/unitrack.php` flags so business rules stay centralized.
     */
    public function countsAsAttended(): bool
    {
        return match ($this) {
            self::Present => true,
            self::Absent => false,
            self::Late => (bool) config('unitrack.late_counts_as_present', true),
            self::Leave => (bool) config('unitrack.approved_leave_counts_as_present', true),
        };
    }

    /**
     * Dark-theme semantic Tailwind utility classes for status badges.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Present => 'bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/30',
            self::Absent => 'bg-rose-500/15 text-rose-300 ring-1 ring-rose-500/30',
            self::Late => 'bg-amber-500/15 text-amber-300 ring-1 ring-amber-500/30',
            self::Leave => 'bg-sky-500/15 text-sky-300 ring-1 ring-sky-500/30',
        };
    }
}
