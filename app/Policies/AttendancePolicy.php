<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

/**
 * Authorizes attendance record reads, 24h teacher edits, Admin overrides,
 * and audit trail inspection.
 */
final class AttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Attendance $attendance): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isStudent()) {
            return $attendance->student_id === $user->id;
        }

        if ($user->isTeacher()) {
            return $attendance->classSession()
                ->whereHas('section', static fn ($q) => $q->where('teacher_id', $user->id))
                ->exists();
        }

        return false;
    }

    public function update(User $user, Attendance $attendance): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->isTeacher()) {
            return false;
        }

        $session = $attendance->relationLoaded('classSession')
            ? $attendance->classSession
            : $attendance->classSession()->with('section')->first();

        return $session !== null
            && $session->isWithinEditWindow()
            && $session->section()->where('teacher_id', $user->id)->exists();
    }

    public function override(User $user, Attendance $attendance): bool
    {
        return $user->isAdmin();
    }

    public function viewAudits(User $user, Attendance $attendance): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isTeacher()
            && $attendance->classSession()
                ->whereHas('section', static fn ($q) => $q->where('teacher_id', $user->id))
                ->exists();
    }
}
