<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\User;

/**
 * Persistence contract for UniTrack user accounts across authentication and user management.
 */
interface UserRepositoryInterface
{
    /**
     * Locate a user by Roll Number (`CSC-24S-050`), Employee ID (`FAC-1001`),
     * or optional lowercase Email address.
     */
    public function findByLoginIdentifier(string $identifier): ?User;

    /**
     * Persist a newly created user account from server-validated attributes.
     *
     * @param array<string, mixed> $attributes
     */
    public function create(array $attributes): User;

    /**
     * Update allowed profile fields for an authenticated user.
     *
     * @param array<string, mixed> $attributes
     */
    public function updateProfile(User $user, array $attributes): User;

    /**
     * Record the user's most recent successful login timestamp.
     */
    public function recordLastLogin(User $user): void;
}
