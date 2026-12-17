<?php

namespace Database\Factories;

use App\Models\CourseDay;
use App\Models\DayResource;
use App\ResourceType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DayResource>
 */
class DayResourceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_day_id' => CourseDay::factory(),
            'type' => ResourceType::RichText,
            'title' => fake()->sentence(3),
            'body' => '<p>'.fake()->paragraph().'</p>',
            'position' => 1,
        ];
    }

    public function pdf(string $path = 'course-resources/example.pdf'): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => ResourceType::Pdf,
            'body' => null,
            'file_path' => $path,
            'file_name' => 'example.pdf',
        ]);
    }
}
