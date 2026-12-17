<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\DayResource;
use App\Models\Enrollment;
use App\Models\User;
use App\ResourceType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LearnerProgressTest extends TestCase
{
    use RefreshDatabase;

    private User $learner;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->learner = User::factory()->create();
        $this->course = Course::factory()->create(['duration_days' => 3]);
        $this->course->days()->update(['question' => 'What did you learn today?']);
    }

    private function enroll(): Enrollment
    {
        return Enrollment::factory()->create(['user_id' => $this->learner->id, 'course_id' => $this->course->id]);
    }

    private function submitAnswer(int $dayNumber, string $answer = 'A thoughtful answer about agents.'): TestResponse
    {
        return $this->actingAs($this->learner)
            ->post(route('courses.days.submit', [$this->course, $dayNumber]), ['answer' => $answer]);
    }

    public function test_new_learners_get_access_to_every_published_course(): void
    {
        Course::factory()->unpublished()->create(['title' => 'Secret Draft']);

        $newLearner = User::factory()->create();
        $this->actingAs($newLearner);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee($this->course->title)
            ->assertSee('Continue Day 1')
            ->assertDontSee('Secret Draft');

        $this->assertSame([$this->course->id], $newLearner->enrollments()->pluck('course_id')->all());
    }

    public function test_courses_published_later_are_added_to_the_learners_dashboard(): void
    {
        $this->enroll();
        $later = Course::factory()->unpublished()->create(['title' => 'Prompting Basics']);

        $this->actingAs($this->learner)->get(route('dashboard'))->assertDontSee('Prompting Basics');

        $later->update(['is_published' => true]);

        $this->actingAs($this->learner)->get(route('dashboard'))->assertSee('Prompting Basics');
        $this->assertDatabaseHas('enrollments', ['user_id' => $this->learner->id, 'course_id' => $later->id]);
    }

    public function test_learner_can_open_day_one_of_any_published_course_directly(): void
    {
        $this->actingAs($this->learner)
            ->get(route('courses.days.show', [$this->course, 1]))
            ->assertOk();

        $this->assertDatabaseHas('enrollments', ['user_id' => $this->learner->id, 'course_id' => $this->course->id]);
    }

    public function test_learner_cannot_see_an_unpublished_course(): void
    {
        $draft = Course::factory()->unpublished()->create();

        $this->actingAs($this->learner)->get(route('courses.show', $draft))->assertNotFound();
        $this->actingAs($this->learner)->get(route('courses.days.show', [$draft, 1]))->assertNotFound();

        $this->assertDatabaseCount('enrollments', 0);
    }

    public function test_admins_preview_courses_without_being_enrolled(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('courses.days.show', [$this->course, 3]))->assertOk();
        $this->actingAs($admin)
            ->post(route('courses.days.submit', [$this->course, 1]), ['answer' => 'An admin trying to answer.'])
            ->assertForbidden();

        $this->assertDatabaseCount('enrollments', 0);
    }

    public function test_day_one_is_open_and_later_days_are_locked(): void
    {
        $this->enroll();

        $this->actingAs($this->learner)
            ->get(route('courses.days.show', [$this->course, 1]))
            ->assertOk()
            ->assertSee('What did you learn today?');

        $this->actingAs($this->learner)
            ->get(route('courses.days.show', [$this->course, 2]))
            ->assertRedirect(route('courses.show', $this->course))
            ->assertSessionHas('warning', 'Day 2 is locked. Finish Day 1 first.');
    }

    public function test_an_answer_is_required_to_unlock_the_next_day(): void
    {
        $this->enroll();

        $this->submitAnswer(1, '')->assertSessionHasErrors(['answer' => 'Please answer the question to unlock the next day.']);
        $this->submitAnswer(1, 'too short')->assertSessionHasErrors('answer');

        $this->assertDatabaseCount('day_submissions', 0);
    }

    public function test_answering_a_day_unlocks_the_next_day(): void
    {
        $enrollment = $this->enroll();

        $this->submitAnswer(1)->assertRedirect(route('courses.days.show', [$this->course, 2]));

        $this->assertDatabaseHas('day_submissions', [
            'enrollment_id' => $enrollment->id,
            'answer' => 'A thoughtful answer about agents.',
        ]);
        $this->actingAs($this->learner)->get(route('courses.days.show', [$this->course, 2]))->assertOk();
        $this->actingAs($this->learner)->get(route('courses.days.show', [$this->course, 3]))->assertRedirect();
    }

    public function test_learner_cannot_answer_a_locked_day(): void
    {
        $this->enroll();

        $this->submitAnswer(2)->assertForbidden();

        $this->assertDatabaseCount('day_submissions', 0);
    }

    public function test_answers_cannot_be_submitted_twice(): void
    {
        $this->enroll();

        $this->submitAnswer(1, 'My first answer to the question.');
        $this->submitAnswer(1, 'Trying to change my answer later.');

        $this->assertDatabaseCount('day_submissions', 1);
        $this->assertDatabaseHas('day_submissions', ['answer' => 'My first answer to the question.']);
    }

    public function test_days_without_a_question_can_be_marked_complete(): void
    {
        $this->enroll();
        $this->course->days()->where('day_number', 1)->update(['question' => null]);

        $this->submitAnswer(1, '')->assertRedirect(route('courses.days.show', [$this->course, 2]));
    }

    public function test_answering_the_last_day_completes_the_course(): void
    {
        $enrollment = $this->enroll();

        $this->submitAnswer(1);
        $this->submitAnswer(2);
        $this->submitAnswer(3)->assertRedirect(route('courses.show', $this->course));

        $this->assertNotNull($enrollment->fresh()->completed_at);
        $this->actingAs($this->learner)->get(route('dashboard'))->assertOk()->assertSee('Completed');
    }

    public function test_pdf_resources_are_only_served_once_their_day_is_unlocked(): void
    {
        Storage::fake();
        Storage::put('course-resources/day2.pdf', '%PDF-1.4');
        $dayTwo = $this->course->days()->where('day_number', 2)->firstOrFail();
        $pdf = DayResource::factory()->pdf('course-resources/day2.pdf')->create(['course_day_id' => $dayTwo->id]);

        $this->enroll();
        $this->actingAs($this->learner)->get(route('resources.file', $pdf))->assertForbidden();

        $this->submitAnswer(1);
        $this->actingAs($this->learner)->get(route('resources.file', $pdf))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_rich_text_and_pdf_resources_can_be_listened_to(): void
    {
        $this->enroll();
        $dayOne = $this->course->days()->where('day_number', 1)->firstOrFail();
        DayResource::factory()->create(['course_day_id' => $dayOne->id, 'title' => 'Reading notes']);
        $pdf = DayResource::factory()->pdf()->create(['course_day_id' => $dayOne->id, 'position' => 2]);
        DayResource::factory()->create([
            'course_day_id' => $dayOne->id,
            'type' => ResourceType::Youtube,
            'body' => null,
            'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'position' => 3,
        ]);

        $response = $this->actingAs($this->learner)
            ->get(route('courses.days.show', [$this->course, 1]))
            ->assertOk();

        $this->assertSame(2, substr_count($response->getContent(), 'x-data="readAloud"'));
        $this->assertSame(1, substr_count($response->getContent(), 'data-pdf-viewer'));
        $response->assertSee(str_replace('/', '\\/', route('resources.file', $pdf)), false);
    }
}
