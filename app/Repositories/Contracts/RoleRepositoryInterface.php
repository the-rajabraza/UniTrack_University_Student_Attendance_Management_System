<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\UserRole;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;

/**
 * Persistence contract for UniTrack RBAC roles.
 */
interface RoleRepositoryInterface
{
    /**
     * Resolve a canonical Role model by its `UserRole` enum slug.
     */
    public function findByEnum(UserRole $role): Role;

    /**
     * Retrieve all roles ordered alphabetically by name.
     *
     * @return Collection<int, Role>
     */
    public function all(): Collection;
}
