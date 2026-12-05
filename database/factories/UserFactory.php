<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Cached hashed password shared across factory instances for fast tests.
     */
    protected static ?string $password;

    /**
     * Monotonic serial counter ensuring collision-free Student IDs and Employee IDs.
     */
    private static int $serial = 1;

    /**
     * Define the model's default state (active Student with canonical `CSC-24S-050` ID).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = self::$serial++;
        $program = ['CSC', 'SEN', 'BDS', 'BAI'][$number % 4];
        $year = 23 + ($number % 4);
        $term = $number % 2 === 0 ? 'S' : 'F';
        $digits = (($number - 1) % 999) + 1;

        return [
            'role_id' => fn (): int => $this->resolveRoleId(UserRole::Student),
            'department_id' => Department::factory(),
            'name' => fake()->name(),
            'email' => sprintf('user%d.%s@unitrack.edu', $number, Str::lower(Str::random(5))),
            'roll_number' => sprintf('%s-%02d%s-%03d', $program, $year, $term, $digits),
            'employee_id' => null,
            'phone' => sprintf('+92300%07d', $number % 10000000),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Password@123'),
            'is_active' => true,
            'last_login_at' => null,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Configure the user as an Administrator (`ADM-XXXX`, no student roll number).
     */
    public function admin(): static
    {
        return $this->state(function (): array {
            $number = self::$serial++;

            return [
                'role_id' => fn (): int => $this->resolveRoleId(UserRole::Admin),
                'department_id' => null,
                'roll_number' => null,
                'employee_id' => sprintf('ADM-%04d', $number),
            ];
        });
    }

    /**
     * Configure the user as a Teacher (`FAC-XXXX`, affiliated with a department).
     */
    public function teacher(): static
    {
        return $this->state(function (): array {
            $number = self::$serial++;

            return [
                'role_id' => fn (): int => $this->resolveRoleId(UserRole::Teacher),
                'roll_number' => null,
                'employee_id' => sprintf('FAC-%04d', 1000 + $number),
            ];
        });
    }

    /**
     * Explicitly configure the user as a Student (`CSC-24S-XXX`).
     */
    public function student(string $program = 'CSC', string $batch = '24S'): static
    {
        return $this->state(function () use ($program, $batch): array {
            $number = self::$serial++;
            $digits = (($number - 1) % 999) + 1;

            return [
                'role_id' => fn (): int => $this->resolveRoleId(UserRole::Student),
                'roll_number' => sprintf('%s-%s-%03d', strtoupper($program), strtoupper($batch), $digits),
                'employee_id' => null,
            ];
        });
    }

    /**
     * Omit the optional email address (`email = null`) to test silent notification skipping.
     */
    public function withoutEmail(): static
    {
        return $this->state(fn (): array => [
            'email' => null,
            'email_verified_at' => null,
        ]);
    }

    /**
     * Mark the account as deactivated (`is_active = false`).
     */
    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (): array => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Resolve (or idempotently create) the canonical Role row for a `UserRole` enum.
     */
    private function resolveRoleId(UserRole $role): int
    {
        return (int) Role::query()->firstOrCreate(
            ['slug' => $role->value],
            [
                'name' => $role->label(),
                'description' => sprintf('%s portal role', $role->label()),
            ],
        )->getKey();
    }
}
