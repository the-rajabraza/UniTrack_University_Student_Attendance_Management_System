<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\EnrollmentStatus;
use App\Models\Section;
use App\Models\User;

/**
 * Authorizes section management and prevents cross-teacher / cross-student IDOR access.
 */
final class SectionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Permitted for Admins, the assigned Teacher, or actively enrolled Students.
     */
    public function view(User $user, Section $section): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            return $section->teacher_id === $user->id;
        }

        if ($user->isStudent()) {
            return $section->enrollments()
                ->where('student_id', $user->id)
                ->where('status', EnrollmentStatus::Active)
                ->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Section $section): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Section $section): bool
    {
        return $user->isAdmin();
    }
}
