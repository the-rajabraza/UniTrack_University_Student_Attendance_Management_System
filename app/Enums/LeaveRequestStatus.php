<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Lifecycle states for student leave submissions in `leave_requests.status`.
 */
enum LeaveRequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    /**
     * Human-readable label for student history and teacher review queues.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending Review',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * Determine whether the request has reached a final state and can no longer transition.
     */
    public function isTerminal(): bool
    {
        return match ($this) {
            self::Pending => false,
            self::Approved, self::Rejected, self::Cancelled => true,
        };
    }

    /**
     * Dark-theme semantic Tailwind utility classes for leave status badges.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-500/15 text-amber-300 ring-1 ring-amber-500/30',
            self::Approved => 'bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/30',
            self::Rejected => 'bg-rose-500/15 text-rose-300 ring-1 ring-rose-500/30',
            self::Cancelled => 'bg-slate-500/15 text-slate-300 ring-1 ring-slate-500/30',
        };
    }
}
