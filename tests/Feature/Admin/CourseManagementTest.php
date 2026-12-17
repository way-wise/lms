<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\DayResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_create_a_course_with_one_day_per_duration_day(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.courses.store'), [
            'title' => 'AaaS 101',
            'description' => 'Agents as a service.',
            'duration_days' => 30,
            'is_published' => '1',
        ]);

        $course = Course::where('title', 'AaaS 101')->firstOrFail();

        $response->assertRedirect(route('admin.courses.show', $course));
        $this->assertSame('aaas-101', $course->slug);
        $this->assertTrue($course->is_published);
        $this->assertTrue($course->creator->is($this->admin));
        $this->assertSame(range(1, 30), $course->days()->pluck('day_number')->all());
        $this->assertSame('Day 1', $course->days()->first()->title);
    }

    public function test_course_slugs_are_unique(): void
    {
        Course::factory()->create(['title' => 'Intro', 'slug' => 'intro']);

        $this->actingAs($this->admin)->post(route('admin.courses.store'), [
            'title' => 'Intro',
            'duration_days' => 3,
        ]);

        $this->assertDatabaseHas('courses', ['slug' => 'intro-2', 'is_published' => false]);
    }

    public function test_course_requires_a_title_and_a_duration_within_limits(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.courses.store'), ['title' => '', 'duration_days' => Course::MAX_DURATION_DAYS + 1])
            ->assertSessionHasErrors(['title', 'duration_days']);

        $this->assertDatabaseCount('courses', 0);
    }

    public function test_changing_the_duration_adds_or_removes_trailing_days(): void
    {
        $course = Course::factory()->create(['duration_days' => 3]);
        $payload = ['title' => $course->title, 'is_published' => '1'];

        $this->actingAs($this->admin)->put(route('admin.courses.update', $course), $payload + ['duration_days' => 5]);
        $this->assertSame([1, 2, 3, 4, 5], $course->days()->pluck('day_number')->all());

        $this->actingAs($this->admin)->put(route('admin.courses.update', $course), $payload + ['duration_days' => 2]);
        $this->assertSame([1, 2], $course->days()->pluck('day_number')->all());
    }

    public function test_deleting_a_course_removes_its_uploaded_files(): void
    {
        Storage::fake();
        Storage::put('course-resources/guide.pdf', 'pdf');

        $course = Course::factory()->create();
        DayResource::factory()->pdf('course-resources/guide.pdf')->create(['course_day_id' => $course->days()->first()->id]);

        $this->actingAs($this->admin)
            ->delete(route('admin.courses.destroy', $course))
            ->assertRedirect(route('admin.courses.index'));

        $this->assertModelMissing($course);
        $this->assertDatabaseCount('day_resources', 0);
        Storage::assertMissing('course-resources/guide.pdf');
    }
}
