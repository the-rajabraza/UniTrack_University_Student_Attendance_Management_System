<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\LeaveRequestStatus;
use App\Models\LeaveRequest;
use App\Models\User;

/**
 * Authorizes student leave submission/cancellation and teacher/admin review.
 */
final class LeaveRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isStudent()) {
            return $leaveRequest->student_id === $user->id;
        }

        if ($user->isTeacher()) {
            return $leaveRequest->section()->where('teacher_id', $user->id)->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isStudent();
    }

    /**
     * Only pending requests may be reviewed by an Admin or the section's assigned Teacher.
     */
    public function review(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($leaveRequest->status !== LeaveRequestStatus::Pending) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isTeacher()
            && $leaveRequest->section()->where('teacher_id', $user->id)->exists();
    }

    /**
     * Only the owning Student may cancel a request while it is still pending.
     */
    public function cancel(User $user, LeaveRequest $leaveRequest): bool
    {
        return $user->isStudent()
            && $leaveRequest->student_id === $user->id
            && $leaveRequest->status === LeaveRequestStatus::Pending;
    }
}
