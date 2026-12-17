<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\User;
use App\ResourceType;
use App\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AaasCourseSeeder extends Seeder
{
    /**
     * Create the "AaaS 101" 30-day course. Skipped when the course already
     * exists, so admins' edits are never overwritten on later seeds.
     */
    public function run(): void
    {
        /** @var array{title: string, slug: string, description: string, days: list<array{title: string, content: string, question: string, links: list<array{0: string, 1: string}>}>} $curriculum */
        $curriculum = require database_path('seeders/data/aaas-101.php');

        if (Course::where('slug', $curriculum['slug'])->exists()) {
            return;
        }

        DB::transaction(function () use ($curriculum): void {
            $course = new Course([
                'title' => $curriculum['title'],
                'slug' => $curriculum['slug'],
                'description' => $curriculum['description'],
                'duration_days' => count($curriculum['days']),
                'is_published' => true,
            ]);
            $course->creator()->associate(User::where('role', UserRole::Admin)->first());
            $course->save();

            foreach ($curriculum['days'] as $index => $dayData) {
                $day = $course->days()->create([
                    'day_number' => $index + 1,
                    'title' => $dayData['title'],
                    'question' => $dayData['question'],
                ]);

                $day->resources()->create([
                    'type' => ResourceType::RichText,
                    'title' => $dayData['title'],
                    'body' => $dayData['content'],
                    'position' => 1,
                ]);

                foreach ($dayData['links'] as $linkIndex => [$title, $url]) {
                    $day->resources()->create([
                        'type' => ResourceType::Link,
                        'title' => $title,
                        'url' => $url,
                        'position' => $linkIndex + 2,
                    ]);
                }
            }
        });
    }
}
