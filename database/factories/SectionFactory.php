<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Course;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Section>
 */
class SectionFactory extends Factory
{
    private static int $sequence = 1;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $index = self::$sequence++;

        return [
            'course_id' => Course::factory(),
            'semester_id' => Semester::factory(),
            'teacher_id' => User::factory()->teacher(),
            'name' => sprintf('SEC-%d', $index),
            'room' => sprintf('Lab-%d', 100 + ($index % 20)),
            'capacity' => 50,
            'schedule_summary' => 'Mon / Wed 10:00 - 11:30',
            'is_active' => true,
        ];
    }
}
