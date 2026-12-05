<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Semester;

/**
 * Persistence contract for academic semesters.
 */
interface SemesterRepositoryInterface
{
    /**
     * Resolve the designated current academic semester (or null if none marked current).
     */
    public function getCurrent(): ?Semester;
}
