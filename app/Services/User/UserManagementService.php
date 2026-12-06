<?php

declare(strict_types=1);

namespace App\Services\User;

use App\Enums\UserRole;
use App\Exceptions\InvalidDomainTransitionException;
use App\Models\Department;
use App\Models\User;
use App\Repositories\Contracts\DepartmentRepositoryInterface;
use App\Repositories\Contracts\RoleRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Orchestrates Administrator user account provisioning, updates, password resets,
 * and safe activation/deactivation toggles while preventing self-lockout.
 */
final readonly class UserManagementService
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private RoleRepositoryInterface $roleRepository,
        private DepartmentRepositoryInterface $departmentRepository,
    ) {}

    /**
     * Paginate filtered users for the Administrator directory.
     *
     * @param  array{search?: string|null, role?: string|null, department_id?: int|null, status?: string|null} $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function listUsers(array $filters = []): LengthAwarePaginator
    {
        return $this->userRepository->paginateFiltered($filters);
    }

    /**
     * Retrieve active departments for user creation/editing dropdowns.
     *
     * @return Collection<int, Department>
     */
    public function getActiveDepartments(): Collection
    {
        return $this->departmentRepository->getActiveList();
    }

    /**
     * Provision a new Administrator, Teacher, or Student account atomically.
     *
     * @param array<string, mixed> $validated
     */
    public function createUser(array $validated): User
    {
        return DB::transaction(function () use ($validated): User {
            $roleEnum = UserRole::from((string) $validated['role']);
            $role = $this->roleRepository->findByEnum($roleEnum);

            return $this->userRepository->create([
                'role_id' => $role->id,
                'department_id' => ! empty($validated['department_id']) ? (int) $validated['department_id'] : null,
                'name' => (string) $validated['name'],
                'email' => $validated['email'] ?? null,
                'roll_number' => $roleEnum === UserRole::Student ? (string) $validated['roll_number'] : null,
                'employee_id' => $roleEnum !== UserRole::Student ? (string) $validated['employee_id'] : null,
                'phone' => $validated['phone'] ?? null,
                'password' => (string) $validated['password'],
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);
        });
    }

    /**
     * Update an existing user account and optionally reset their password.
     *
     * @param array<string, mixed> $validated
     */
    public function updateUser(User $target, array $validated, User $actor): User
    {
        return DB::transaction(function () use ($target, $validated, $actor): User {
            $roleEnum = UserRole::from((string) $validated['role']);
            $isActive = (bool) ($validated['is_active'] ?? true);

            // Protect the signed-in Administrator from locking themselves out.
            if ($target->id === $actor->id) {
                if ($roleEnum !== UserRole::Admin) {
                    throw InvalidDomainTransitionException::fromTo('Administrator', 'admin', $roleEnum->value);
                }

                if (! $isActive) {
                    throw InvalidDomainTransitionException::fromTo('Own Account', 'active', 'inactive');
                }
            }

            // Prevent changing a user's role once historical records are tied to their existing role.
            $currentRole = $target->roleEnum();
            if ($currentRole !== null && $currentRole !== $roleEnum && $this->userRepository->hasRoleBoundRecords($target)) {
                throw new InvalidDomainTransitionException(
                    sprintf(
                        'Cannot change %s from %s to %s because academic records (enrollments, sections, sessions, attendance, or audits) are already linked to this account.',
                        $target->name,
                        $currentRole->label(),
                        $roleEnum->label(),
                    ),
                );
            }

            $role = $this->roleRepository->findByEnum($roleEnum);

            $payload = [
                'role_id' => $role->id,
                'department_id' => ! empty($validated['department_id']) ? (int) $validated['department_id'] : null,
                'name' => (string) $validated['name'],
                'email' => $validated['email'] ?? null,
                'roll_number' => $roleEnum === UserRole::Student ? (string) $validated['roll_number'] : null,
                'employee_id' => $roleEnum !== UserRole::Student ? (string) $validated['employee_id'] : null,
                'phone' => $validated['phone'] ?? null,
                'is_active' => $isActive,
            ];

            if (filled($validated['password'] ?? null)) {
                $payload['password'] = (string) $validated['password'];
            }

            return $this->userRepository->update($target, $payload);
        });
    }

    /**
     * Toggle a user's `is_active` status while blocking self-deactivation.
     */
    public function toggleStatus(User $target, User $actor): User
    {
        if ($target->id === $actor->id) {
            throw InvalidDomainTransitionException::fromTo('Own Account', 'active', 'inactive');
        }

        return DB::transaction(function () use ($target): User {
            return $this->userRepository->update($target, [
                'is_active' => ! $target->is_active,
            ]);
        });
    }
}
