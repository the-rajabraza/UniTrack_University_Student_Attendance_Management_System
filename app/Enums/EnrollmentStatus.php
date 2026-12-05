<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Student section enrollment states stored in `enrollments.status`.
 */
enum EnrollmentStatus: string
{
    case Active = 'active';
    case Dropped = 'dropped';
    case Completed = 'completed';

    /**
     * Human-readable label for section rosters and student transcripts.
     */
    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Dropped => 'Dropped',
            self::Completed => 'Completed',
        };
    }

    /**
     * Dark-theme semantic Tailwind utility classes for enrollment badges.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Active => 'bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/30',
            self::Dropped => 'bg-rose-500/15 text-rose-300 ring-1 ring-rose-500/30',
            self::Completed => 'bg-sky-500/15 text-sky-300 ring-1 ring-sky-500/30',
        };
    }
}
