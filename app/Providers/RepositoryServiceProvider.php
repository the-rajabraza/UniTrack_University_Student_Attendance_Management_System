<?php

declare(strict_types=1);

namespace App\Providers;

use App\Repositories\Contracts\CourseRepositoryInterface;
use App\Repositories\Contracts\DepartmentRepositoryInterface;
use App\Repositories\Contracts\EnrollmentRepositoryInterface;
use App\Repositories\Contracts\RoleRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Repositories\Contracts\SemesterRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Eloquent\EloquentCourseRepository;
use App\Repositories\Eloquent\EloquentDepartmentRepository;
use App\Repositories\Eloquent\EloquentEnrollmentRepository;
use App\Repositories\Eloquent\EloquentRoleRepository;
use App\Repositories\Eloquent\EloquentSectionRepository;
use App\Repositories\Eloquent\EloquentSemesterRepository;
use App\Repositories\Eloquent\EloquentUserRepository;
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
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        RoleRepositoryInterface::class => EloquentRoleRepository::class,
        UserRepositoryInterface::class => EloquentUserRepository::class,
        DepartmentRepositoryInterface::class => EloquentDepartmentRepository::class,
        SemesterRepositoryInterface::class => EloquentSemesterRepository::class,
        CourseRepositoryInterface::class => EloquentCourseRepository::class,
        SectionRepositoryInterface::class => EloquentSectionRepository::class,
        EnrollmentRepositoryInterface::class => EloquentEnrollmentRepository::class,
        // Expanded in Phases 6.1 & 7.1 for ClassSession, Attendance, AttendanceAudit, and LeaveRequest.
    ];

    /**
     * Register repository container bindings.
     */
    public function register(): void
    {
        // Declarative $bindings above are registered automatically by Laravel.
    }
}
