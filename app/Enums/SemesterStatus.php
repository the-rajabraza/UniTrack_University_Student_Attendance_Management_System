<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Academic term lifecycle states stored in `semesters.status`.
 */
enum SemesterStatus: string
{
    case Upcoming = 'upcoming';
    case Active = 'active';
    case Archived = 'archived';

    /**
     * Human-readable label for semester selectors and admin tables.
     */
    public function label(): string
    {
        return match ($this) {
            self::Upcoming => 'Upcoming',
            self::Active => 'Active',
            self::Archived => 'Archived',
        };
    }

    /**
     * Dark-theme semantic Tailwind utility classes for semester status pills.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Upcoming => 'bg-sky-500/15 text-sky-300 ring-1 ring-sky-500/30',
            self::Active => 'bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/30',
            self::Archived => 'bg-slate-500/15 text-slate-300 ring-1 ring-slate-500/30',
        };
    }
}
