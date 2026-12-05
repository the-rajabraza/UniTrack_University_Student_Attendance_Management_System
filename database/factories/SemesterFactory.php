<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SemesterStatus;
use App\Models\Semester;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Semester>
 */
class SemesterFactory extends Factory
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
        $year = 2025 + intdiv($index, 2);
        $term = $index % 2 === 0 ? 'SPR' : 'FALL';
        $termLabel = $term === 'SPR' ? 'Spring' : 'Fall';

        return [
            'code' => sprintf('%s-%d-%d', $term, $year, $index),
            'name' => sprintf('%s %d (%d)', $termLabel, $year, $index),
            'start_date' => sprintf('%d-09-01', $year),
            'end_date' => sprintf('%d-12-31', $year),
            'status' => SemesterStatus::Active,
            'is_current' => false,
        ];
    }

    public function current(): static
    {
        return $this->state(fn (): array => [
            'status' => SemesterStatus::Active,
            'is_current' => true,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (): array => [
            'status' => SemesterStatus::Archived,
            'is_current' => false,
        ]);
    }
}
