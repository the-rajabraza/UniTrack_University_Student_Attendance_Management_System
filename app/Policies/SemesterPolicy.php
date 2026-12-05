<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Semester;
use App\Models\User;

/**
 * Authorizes semester calendar visibility and Admin CRUD.
 */
final class SemesterPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Semester $semester): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Semester $semester): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Semester $semester): bool
    {
        return $user->isAdmin();
    }
}
