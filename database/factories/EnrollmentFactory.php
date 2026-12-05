<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'section_id' => Section::factory(),
            'student_id' => User::factory()->student(),
            'status' => EnrollmentStatus::Active,
            'enrolled_at' => now(),
            'last_shortage_notified_at' => null,
        ];
    }

    public function dropped(): static
    {
        return $this->state(fn (): array => [
            'status' => EnrollmentStatus::Dropped,
        ]);
    }
}
