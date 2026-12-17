<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\CourseDay;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseDay>
 */
class CourseDayFactory extends Factory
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
            'day_number' => 1,
            'title' => fake()->sentence(3),
            'question' => fake()->sentence().'?',
        ];
    }
}
