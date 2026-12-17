<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\DaySubmission;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearnerListTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->course = Course::factory()->create(['title' => 'AaaS 101', 'duration_days' => 4]);
        $this->course->days()->update(['question' => 'What did you learn?']);
    }

    private function learnerWhoAnswered(int $days, array $attributes = []): User
    {
        $learner = User::factory()->create($attributes);
        $enrollment = Enrollment::factory()->create(['user_id' => $learner->id, 'course_id' => $this->course->id]);

        $this->course->days()->where('day_number', '<=', $days)->get()->each(
            fn ($day) => DaySubmission::factory()->create([
                'enrollment_id' => $enrollment->id,
                'course_day_id' => $day->id,
                'answer' => "Answer for day {$day->day_number}",
            ]),
        );

        return $learner;
    }

    public function test_admin_sees_each_learner_with_their_progress(): void
    {
        $this->learnerWhoAnswered(2, ['name' => 'Rahim Learner']);
        User::factory()->create(['name' => 'Fresh Learner']);
        User::factory()->admin()->create(['name' => 'Other Admin']);

        $this->actingAs($this->admin)->get(route('admin.learners.index'))
            ->assertOk()
            ->assertSeeInOrder(['Rahim Learner', 'AaaS 101', 'Day 3/4', 'Active'])
            ->assertSeeInOrder(['Fresh Learner', "Hasn't opened a course yet", 'Not started'])
            ->assertDontSee('Other Admin');
    }

    public function test_learners_without_recent_answers_are_marked_inactive(): void
    {
        $this->travel(-5)->days();
        $this->learnerWhoAnswered(1, ['name' => 'Quiet Learner']);
        $this->travelBack();

        $this->actingAs($this->admin)->get(route('admin.learners.index'))
            ->assertSeeInOrder(['Quiet Learner', 'Inactive']);
    }

    public function test_admin_can_search_learners_by_name_or_email(): void
    {
        User::factory()->create(['name' => 'Rahim Learner', 'email' => 'rahim@example.com']);
        User::factory()->create(['name' => 'Nadia Learner', 'email' => 'nadia@example.com']);

        $this->actingAs($this->admin)->get(route('admin.learners.index', ['search' => 'nadia@']))
            ->assertOk()
            ->assertSee('Nadia Learner')
            ->assertDontSee('Rahim Learner');
    }

    public function test_admin_sees_a_learners_answers_and_completion(): void
    {
        $learner = $this->learnerWhoAnswered(4, ['name' => 'Finisher']);

        $this->actingAs($this->admin)->get(route('admin.learners.show', $learner))
            ->assertOk()
            ->assertSee('100%')
            ->assertSee('What did you learn?')
            ->assertSee('Answer for day 4')
            ->assertSee('Completed');
    }

    public function test_admin_accounts_have_no_learner_page(): void
    {
        $this->actingAs($this->admin)->get(route('admin.learners.show', $this->admin))->assertNotFound();
    }

    public function test_learners_cannot_view_the_learner_list(): void
    {
        $learner = User::factory()->create();

        $this->actingAs($learner)->get(route('admin.learners.index'))->assertForbidden();
        $this->actingAs($learner)->get(route('admin.learners.show', $learner))->assertForbidden();
    }
}
