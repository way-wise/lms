<?php

namespace Database\Factories;

use App\Models\CourseDay;
use App\Models\DaySubmission;
use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DaySubmission>
 */
class DaySubmissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'course_day_id' => CourseDay::factory(),
            'answer' => fake()->paragraph(),
        ];
    }
}
