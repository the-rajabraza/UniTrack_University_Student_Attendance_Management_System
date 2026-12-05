<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = fake()->unique()->lexify('role_??????');

        return [
            'name' => ucfirst(str_replace('_', ' ', $slug)),
            'slug' => $slug,
            'description' => fake()->sentence(),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (): array => [
            'name' => UserRole::Admin->label(),
            'slug' => UserRole::Admin->value,
            'description' => 'University system administrator with full portal access.',
        ]);
    }

    public function teacher(): static
    {
        return $this->state(fn (): array => [
            'name' => UserRole::Teacher->label(),
            'slug' => UserRole::Teacher->value,
            'description' => 'Faculty instructor managing assigned course sections and attendance.',
        ]);
    }

    public function student(): static
    {
        return $this->state(fn (): array => [
            'name' => UserRole::Student->label(),
            'slug' => UserRole::Student->value,
            'description' => 'Enrolled university student viewing attendance and submitting leave requests.',
        ]);
    }
}
