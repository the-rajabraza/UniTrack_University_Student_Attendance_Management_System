<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\EnrollmentStatus;
use App\Models\ClassSession;
use App\Models\Section;
use App\Models\User;

/**
 * Authorizes class session scheduling, attendance marking (with 24h edit window),
 * administrative overrides, and session lock toggles.
 */
final class ClassSessionPolicy
{
    public function view(User $user, ClassSession $session): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            return $session->section()->where('teacher_id', $user->id)->exists();
        }

        if ($user->isStudent()) {
            return $session->section()
                ->whereHas('enrollments', static function ($query) use ($user): void {
                    $query->where('student_id', $user->id)
                        ->where('status', EnrollmentStatus::Active);
                })
                ->exists();
        }

        return false;
    }

    /**
     * Admins may schedule sessions for any section; Teachers only for assigned sections.
     */
    public function create(User $user, Section $section): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isTeacher() && $section->teacher_id === $user->id;
    }

    public function update(User $user, ClassSession $session): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isTeacher()
            && $session->isWithinEditWindow()
            && $session->section()->where('teacher_id', $user->id)->exists();
    }

    /**
     * Enforces both section ownership and the 24-hour teacher edit window.
     */
    public function markAttendance(User $user, ClassSession $session): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isTeacher()
            && $session->isWithinEditWindow()
            && $session->section()->where('teacher_id', $user->id)->exists();
    }

    public function overrideAttendance(User $user, ClassSession $session): bool
    {
        return $user->isAdmin();
    }

    public function toggleLock(User $user, ClassSession $session): bool
    {
        return $user->isAdmin();
    }
}
