<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\CourseDay;
use App\Models\DayResource;
use App\Models\User;
use App\ResourceType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DayResourceManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Course $course;

    private CourseDay $day;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->course = Course::factory()->create();
        $this->day = $this->course->days()->first();
    }

    public function test_admin_can_set_the_day_title_and_question(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.courses.days.update', [$this->course, $this->day]), [
                'title' => 'What is AaaS?',
                'question' => 'Explain AaaS in your own words.',
            ])
            ->assertRedirect(route('admin.courses.days.edit', [$this->course, $this->day]));

        $this->assertSame('Explain AaaS in your own words.', $this->day->fresh()->question);
    }

    public function test_admin_can_add_rich_text_and_unsafe_html_is_removed(): void
    {
        $this->actingAs($this->admin)->post(route('admin.resources.store', $this->day), [
            'type' => ResourceType::RichText->value,
            'title' => 'Reading',
            'body' => '<h2 onclick="steal()">Hello</h2><script>alert(1)</script><p><a href="javascript:alert(1)">bad</a> <a href="https://example.com">good</a></p>',
        ])->assertSessionHasNoErrors();

        $body = $this->day->resources()->firstOrFail()->body;

        $this->assertStringContainsString('<h2>Hello</h2>', $body);
        $this->assertStringContainsString('<a href="https://example.com"', $body);
        $this->assertStringNotContainsString('script', $body);
        $this->assertStringNotContainsString('javascript:', $body);
        $this->assertStringNotContainsString('onclick', $body);
    }

    public function test_youtube_resources_need_a_valid_youtube_link(): void
    {
        $this->actingAs($this->admin)->post(route('admin.resources.store', $this->day), [
            'type' => ResourceType::Youtube->value,
            'title' => 'Video',
            'url' => 'https://example.com/video',
        ])->assertSessionHasErrorsIn('resource', ['url' => 'Please enter a valid YouTube video link.']);

        $this->actingAs($this->admin)->post(route('admin.resources.store', $this->day), [
            'type' => ResourceType::Youtube->value,
            'title' => 'Video',
            'url' => 'https://youtu.be/dQw4w9WgXcQ?t=10',
        ])->assertSessionHasNoErrors();

        $this->assertSame(
            'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
            $this->day->resources()->firstOrFail()->youtubeEmbedUrl(),
        );
    }

    public function test_external_links_need_a_url(): void
    {
        $this->actingAs($this->admin)->post(route('admin.resources.store', $this->day), [
            'type' => ResourceType::Link->value,
            'title' => 'Docs',
        ])->assertSessionHasErrorsIn('resource', ['url' => 'Please enter a link.']);

        $this->assertDatabaseCount('day_resources', 0);
    }

    public function test_admin_can_upload_replace_and_remove_a_pdf(): void
    {
        Storage::fake();

        $this->actingAs($this->admin)->post(route('admin.resources.store', $this->day), [
            'type' => ResourceType::Pdf->value,
            'title' => 'Handout',
            'file' => UploadedFile::fake()->create('handout.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $resource = $this->day->resources()->firstOrFail();
        $originalPath = $resource->file_path;
        $this->assertSame('handout.pdf', $resource->file_name);
        Storage::assertExists($originalPath);

        $this->actingAs($this->admin)->put(route('admin.resources.update', $resource), [
            'type' => ResourceType::Pdf->value,
            'title' => 'Handout v2',
            'file' => UploadedFile::fake()->create('handout-v2.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $resource->refresh();
        Storage::assertMissing($originalPath);
        Storage::assertExists($resource->file_path);

        $this->actingAs($this->admin)->delete(route('admin.resources.destroy', $resource));

        $this->assertModelMissing($resource);
        Storage::assertMissing($resource->file_path);
    }

    public function test_pdf_resources_only_accept_pdf_files(): void
    {
        Storage::fake();

        $this->actingAs($this->admin)->post(route('admin.resources.store', $this->day), [
            'type' => ResourceType::Pdf->value,
            'title' => 'Handout',
            'file' => UploadedFile::fake()->create('handout.exe', 10),
        ])->assertSessionHasErrorsIn('resource', 'file');

        $this->assertDatabaseCount('day_resources', 0);
    }

    public function test_learners_cannot_manage_resources(): void
    {
        $resource = DayResource::factory()->create(['course_day_id' => $this->day->id]);

        $this->actingAs(User::factory()->create())
            ->delete(route('admin.resources.destroy', $resource))
            ->assertForbidden();

        $this->assertModelExists($resource);
    }
}
