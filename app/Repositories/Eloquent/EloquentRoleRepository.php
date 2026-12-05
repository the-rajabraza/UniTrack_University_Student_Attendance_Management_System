<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\UserRole;
use App\Models\Role;
use App\Repositories\Contracts\RoleRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Eloquent implementation of `RoleRepositoryInterface`.
 *
 * @extends BaseRepository<Role>
 */
final class EloquentRoleRepository extends BaseRepository implements RoleRepositoryInterface
{
    protected function query(): Builder
    {
        return Role::query();
    }

    public function findByEnum(UserRole $role): Role
    {
        return $this->query()
            ->where('slug', $role->value)
            ->firstOrFail();
    }

    public function all(): Collection
    {
        return $this->query()
            ->orderBy('name')
            ->get();
    }
}
