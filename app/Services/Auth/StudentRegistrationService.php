<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Contracts\RoleRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;

/**
 * Handles hardened public Student self-registration.
 *
 * Security invariant: unconditionally resolves `UserRole::Student` server-side
 * via `RoleRepositoryInterface` and explicitly picks only whitelisted student
 * registration attributes — ignoring any client-supplied `role_id`, `role`,
 * `employee_id`, or `is_active` parameters.
 */
final readonly class StudentRegistrationService
{
    public function __construct(
        private RoleRepositoryInterface $roleRepository,
        private UserRepositoryInterface $userRepository,
    ) {}

    /**
     * Register a new active Student account with optional email.
     *
     * @param  array{
     *     name: string,
     *     roll_number: string,
     *     department_id: int,
     *     email?: string|null,
     *     phone?: string|null,
     *     password: string
     * } $validatedData Validated input exclusively from `StudentRegisterRequest`.
     */
    public function registerStudent(array $validatedData): User
    {
        /** @var User $student */
        $student = DB::transaction(function () use ($validatedData): User {
            $studentRole = $this->roleRepository->findByEnum(UserRole::Student);

            return $this->userRepository->create([
                'role_id' => $studentRole->id,
                'department_id' => (int) $validatedData['department_id'],
                'name' => $validatedData['name'],
                'roll_number' => $validatedData['roll_number'],
                'employee_id' => null,
                'email' => $validatedData['email'] ?? null,
                'phone' => $validatedData['phone'] ?? null,
                'password' => $validatedData['password'],
                'is_active' => true,
            ]);
        });

        event(new Registered($student));

        return $student;
    }
}
