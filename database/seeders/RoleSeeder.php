<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds UniTrack's three canonical RBAC roles.
 *
 * Safe to execute repeatedly across local development, testing, and production.
 */
class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $definitions = [
            [
                'slug' => UserRole::Admin->value,
                'name' => UserRole::Admin->label(),
                'description' => 'University administrator managing academic setup, users, overrides, and reports.',
            ],
            [
                'slug' => UserRole::Teacher->value,
                'name' => UserRole::Teacher->label(),
                'description' => 'Faculty instructor marking class attendance, reviewing leaves, and viewing class reports.',
            ],
            [
                'slug' => UserRole::Student->value,
                'name' => UserRole::Student->label(),
                'description' => 'Enrolled student tracking live course attendance and submitting leave requests.',
            ],
        ];

        foreach ($definitions as $roleData) {
            Role::query()->updateOrCreate(
                ['slug' => $roleData['slug']],
                [
                    'name' => $roleData['name'],
                    'description' => $roleData['description'],
                ],
            );
        }
    }
}
