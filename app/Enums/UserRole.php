<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Canonical UniTrack user portal roles matching `roles.slug`.
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Teacher = 'teacher';
    case Student = 'student';

    /**
     * Human-readable display label for navigation rails, badges, and forms.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Teacher => 'Teacher',
            self::Student => 'Student',
        };
    }

    /**
     * Named route entrypoint for the role's primary dashboard portal.
     */
    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Teacher => 'teacher.dashboard',
            self::Student => 'student.dashboard',
        };
    }

    /**
     * Dark-theme semantic Tailwind utility classes for role pills.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Admin => 'bg-brand-tint text-brand-400 ring-1 ring-brand-500/30',
            self::Teacher => 'bg-sky-500/15 text-sky-300 ring-1 ring-sky-500/30',
            self::Student => 'bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/30',
        };
    }
}
