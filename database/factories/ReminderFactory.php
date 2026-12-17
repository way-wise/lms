<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Reminder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reminder>
 */
class ReminderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'subject' => fake()->sentence(4),
            'body' => fake()->paragraph(),
            'sent_count' => 1,
            'failed_count' => 0,
        ];
    }
}
