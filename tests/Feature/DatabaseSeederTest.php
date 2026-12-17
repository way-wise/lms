<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use App\ResourceType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_initial_admin_and_the_aaas_course(): void
    {
        $this->seed();

        $admin = User::where('email', 'shohanh1@gmail.com')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check('123456789', $admin->password));

        $course = Course::where('title', 'AaaS 101 - Fundamentals of Agent as a Service')->firstOrFail();
        $this->assertTrue($course->is_published);
        $this->assertSame(30, $course->duration_days);
        $this->assertSame(range(1, 30), $course->days()->pluck('day_number')->all());

        $course->days()->with('resources')->get()->each(function ($day): void {
            $this->assertTrue($day->hasQuestion(), "Day {$day->day_number} has no question.");
            $this->assertSame(ResourceType::RichText, $day->resources->first()?->type, "Day {$day->day_number} has no lesson.");
        });

        $this->assertSame('What is Agent as a Service (AaaS)?', $course->days()->first()->title);
    }

    public function test_seeding_again_keeps_existing_data_and_the_admin_password(): void
    {
        $this->seed();

        $admin = User::where('email', 'shohanh1@gmail.com')->firstOrFail();
        $admin->update(['password' => 'a-new-strong-password']);
        Course::firstOrFail()->update(['title' => 'Edited by admin']);

        $this->seed();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('courses', 1);
        $this->assertDatabaseHas('courses', ['title' => 'Edited by admin']);
        $this->assertTrue(Hash::check('a-new-strong-password', $admin->fresh()->password));
    }
}
