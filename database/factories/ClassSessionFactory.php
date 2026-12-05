<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ClassSession;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassSession>
 */
class ClassSessionFactory extends Factory
{
    private static int $dayOffset = 1;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $offset = self::$dayOffset++;

        return [
            'section_id' => Section::factory(),
            'created_by' => User::factory()->teacher(),
            'session_date' => now()->subDays($offset)->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '10:30:00',
            'topic' => fake()->sentence(5),
            'marked_at' => now()->subHours(2),
            'is_locked' => false,
        ];
    }

    /**
     * Mark the session outside the 24-hour teacher edit window.
     */
    public function expiredEditWindow(): static
    {
        return $this->state(fn (): array => [
            'marked_at' => now()->subHours(30),
        ]);
    }

    /**
     * Manually lock the session.
     */
    public function locked(): static
    {
        return $this->state(fn (): array => [
            'is_locked' => true,
        ]);
    }
}
