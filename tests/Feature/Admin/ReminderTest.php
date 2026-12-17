<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\DaySubmission;
use App\Models\Enrollment;
use App\Models\Reminder;
use App\Models\User;
use App\Notifications\LearnerReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class ReminderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->course = Course::factory()->create(['title' => 'AaaS 101', 'duration_days' => 3]);
    }

    /**
     * Enroll a learner who answered Day 1 a given number of days ago.
     */
    private function learnerQuietFor(int $days, string $name): User
    {
        $learner = User::factory()->create(['name' => $name]);
        $enrollment = Enrollment::factory()->for($learner)->for($this->course)->create(['created_at' => now()->subDays(20)]);
        DaySubmission::factory()->for($enrollment)->create([
            'course_day_id' => $this->course->days()->where('day_number', 1)->value('id'),
            'created_at' => now()->subDays($days),
        ]);

        return $learner;
    }

    public function test_page_lists_only_learners_quiet_for_the_chosen_number_of_days(): void
    {
        $this->learnerQuietFor(5, 'Quiet Learner');
        $this->learnerQuietFor(1, 'Busy Learner');

        $neverStarted = User::factory()->create(['name' => 'Never Started']);
        Enrollment::factory()->for($neverStarted)->for($this->course)->create(['created_at' => now()->subDays(10)]);

        $finished = User::factory()->create(['name' => 'Finished Learner']);
        Enrollment::factory()->for($finished)->for($this->course)->create(['created_at' => now()->subDays(10), 'completed_at' => now()->subDays(5)]);

        $pending = User::factory()->unverified()->create(['name' => 'Pending Learner', 'invited_at' => now()->subDays(10)]);
        Enrollment::factory()->for($pending)->for($this->course)->create(['created_at' => now()->subDays(10)]);

        $this->actingAs($this->admin)
            ->get(route('admin.reminders.create', ['course' => $this->course->id, 'days' => 3]))
            ->assertOk()
            ->assertSee('Quiet Learner')
            ->assertSee('Never Started')
            ->assertSee('On Day 2 of 3')
            ->assertDontSee('Busy Learner')
            ->assertDontSee('Finished Learner')
            ->assertDontSee('Pending Learner');
    }

    public function test_empty_list_explains_who_was_left_out_and_zero_days_lists_everyone_unfinished(): void
    {
        $this->learnerQuietFor(0, 'Busy Learner');
        User::factory()->unverified()->create(['invited_at' => now()]);

        $this->actingAs($this->admin)
            ->get(route('admin.reminders.create', ['course' => $this->course->id, 'days' => 3]))
            ->assertOk()
            ->assertSee('0 lagging learners')
            ->assertSee("Not listed: 1 answered in the last 3 days · 1 hasn't accepted the invitation")
            ->assertDontSee('Busy Learner');

        $this->get(route('admin.reminders.create', ['course' => $this->course->id, 'days' => 0]))
            ->assertOk()
            ->assertSee('1 lagging learner')
            ->assertSee('Busy Learner');
    }

    public function test_admin_sends_a_personalized_reminder_to_selected_learners_only(): void
    {
        Notification::fake();
        $quiet = $this->learnerQuietFor(5, 'Karim');
        $unticked = $this->learnerQuietFor(6, 'Unticked');

        $this->actingAs($this->admin)
            ->post(route('admin.reminders.store'), [
                'course_id' => $this->course->id,
                'subject' => '{name}, {course} misses you',
                'body' => "Hi {name},\n\nDay {day} is waiting. You've been away {days_inactive} days.",
                'learner_ids' => [$quiet->id],
            ])
            ->assertRedirect(route('admin.reminders.create', ['course' => $this->course->id]))
            ->assertSessionHas('status', 'Reminder emailed to 1 learner.');

        Notification::assertSentTo($quiet, LearnerReminder::class, function (LearnerReminder $reminder) use ($quiet): bool {
            $mail = $reminder->toMail($quiet);

            return $mail->subject === 'Karim, AaaS 101 misses you'
                && $mail->introLines === ['Hi Karim,', "Day 2 is waiting. You've been away 5 days."]
                && $mail->actionText === 'Continue Day 2'
                && $mail->actionUrl === route('courses.days.show', [$this->course, 2]);
        });
        Notification::assertNotSentTo($unticked, LearnerReminder::class);

        $reminder = Reminder::sole();
        $this->assertSame(1, $reminder->sent_count);
        $this->assertSame($this->admin->id, $reminder->sent_by);
        $this->assertTrue($reminder->recipients->first()->is($quiet));

        $this->get(route('admin.reminders.create', ['course' => $this->course->id]))
            ->assertOk()
            ->assertSee('Reminded 0 seconds ago')
            ->assertSee('Never reminded');
    }

    public function test_learners_not_enrolled_in_the_course_are_rejected(): void
    {
        Notification::fake();
        $outsider = User::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.reminders.store'), [
                'course_id' => $this->course->id,
                'subject' => 'Hello',
                'body' => 'Come back',
                'learner_ids' => [$outsider->id],
            ])
            ->assertSessionHasErrors('learner_ids.0');

        $this->actingAs($this->admin)
            ->post(route('admin.reminders.store'), ['course_id' => $this->course->id, 'subject' => '', 'body' => ''])
            ->assertSessionHasErrors(['subject', 'body', 'learner_ids']);

        Notification::assertNothingSent();
        $this->assertDatabaseCount('reminders', 0);
    }

    public function test_failed_deliveries_are_reported_and_recorded(): void
    {
        $learner = $this->learnerQuietFor(5, 'Karim');
        Notification::shouldReceive('send')->andThrow(new RuntimeException('SMTP down'));

        $this->actingAs($this->admin)
            ->post(route('admin.reminders.store'), [
                'course_id' => $this->course->id,
                'subject' => 'Hello',
                'body' => 'Come back',
                'learner_ids' => [$learner->id],
            ])
            ->assertSessionHas('warning');

        $this->assertSame(1, Reminder::sole()->failed_count);
        $this->assertDatabaseHas('reminder_recipients', ['user_id' => $learner->id, 'delivered' => false]);
    }

    public function test_learners_cannot_send_reminders(): void
    {
        $learner = User::factory()->create();

        $this->actingAs($learner)->get(route('admin.reminders.create'))->assertForbidden();
        $this->actingAs($learner)->post(route('admin.reminders.store'), [])->assertForbidden();
    }
}
