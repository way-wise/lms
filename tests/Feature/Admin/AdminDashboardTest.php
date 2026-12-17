<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\DaySubmission;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->course = Course::factory()->create(['duration_days' => 3]);
    }

    private function learnerWhoAnswered(int $days): Enrollment
    {
        $enrollment = Enrollment::factory()->create(['course_id' => $this->course->id]);

        $this->course->days()->where('day_number', '<=', $days)->get()->each(
            fn ($day) => DaySubmission::factory()->create(['enrollment_id' => $enrollment->id, 'course_day_id' => $day->id]),
        );

        return $enrollment;
    }

    public function test_charts_summarise_activity_status_and_how_far_learners_get(): void
    {
        $this->travel(-10)->days();
        $this->learnerWhoAnswered(1);
        $this->travelBack();

        $this->learnerWhoAnswered(2);
        $this->learnerWhoAnswered(3)->update(['completed_at' => now()]);
        User::factory()->create(['invited_at' => now(), 'email_verified_at' => null]);
        User::factory()->create();

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Daily answers')
            ->assertSee('How far learners get')
            ->assertViewHas('learnerStatuses', [
                'Active' => 1,
                'Inactive' => 1,
                'Not started' => 1,
                'Completed' => 1,
                'Invitation pending' => 1,
            ])
            ->assertViewHas('dayReach', fn ($reach) => $reach->pluck('count')->all() === [3, 2, 1]);

        $daily = $response->viewData('dailyAnswers');
        $this->assertCount(30, $daily);
        $this->assertSame(5, $daily->last()['count']);
        $this->assertSame(6, $daily->sum('count'));
    }
}
