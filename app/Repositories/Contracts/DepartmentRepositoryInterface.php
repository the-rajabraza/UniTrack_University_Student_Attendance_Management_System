<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Department;
use Illuminate\Database\Eloquent\Collection;

/**
 * Persistence contract for academic departments.
 */
interface DepartmentRepositoryInterface
{
    /**
     * Retrieve all active departments ordered by name for registration and filter dropdowns.
     *
     * @return Collection<int, Department>
     */
    public function getActiveList(): Collection;
}
