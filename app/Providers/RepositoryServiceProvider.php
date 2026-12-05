<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Binds UniTrack Repository Interfaces to their Eloquent implementations.
 *
 * Keeps Services and Controllers decoupled from concrete data-access classes
 * so domain logic remains unit-testable and query optimizations stay isolated.
 */
final class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * All container interface-to-implementation bindings for domain repositories.
     *
     * Populated incrementally as repositories are introduced in Phases 5, 6, and 7.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        // Phase 5.1: Role, User, Department, Semester, Course, Section, Enrollment
        // Phase 6.1: ClassSession, Attendance, AttendanceAudit
        // Phase 7.1: LeaveRequest
    ];

    /**
     * Register repository container bindings.
     */
    public function register(): void
    {
        // Declarative $bindings above are registered automatically by Laravel.
    }
}
