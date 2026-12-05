<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Course;
use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    private static int $sequence = 101;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = self::$sequence++;
        $prefix = ['CSC', 'SEN', 'BDS'][$number % 3];

        return [
            'department_id' => Department::factory(),
            'code' => sprintf('%s-%03d', $prefix, $number),
            'title' => fake()->words(3, true),
            'credit_hours' => fake()->numberBetween(2, 4),
            'description' => fake()->sentence(12),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
