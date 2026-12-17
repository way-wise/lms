<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Notifications\LearnerInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class LearnerInvitationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Head Admin']);
    }

    private function inviteLearner(): User
    {
        $this->actingAs($this->admin)->post(route('admin.learners.store'), [
            'name' => 'Rahim Learner',
            'email' => 'rahim@example.com',
        ]);
        auth()->logout();

        return User::where('email', 'rahim@example.com')->firstOrFail();
    }

    public function test_admin_adds_a_learner_and_an_invitation_is_emailed(): void
    {
        Notification::fake();

        $response = $this->actingAs($this->admin)->post(route('admin.learners.store'), [
            'name' => 'Rahim Learner',
            'email' => 'rahim@example.com',
        ]);

        $learner = User::where('email', 'rahim@example.com')->firstOrFail();
        $response->assertRedirect(route('admin.learners.show', $learner))
            ->assertSessionHas('status', 'Rahim Learner was added and an invitation was emailed to rahim@example.com.');

        $this->assertFalse($learner->isAdmin());
        $this->assertTrue($learner->hasPendingInvitation());
        Notification::assertSentTo($learner, LearnerInvitation::class, function (LearnerInvitation $invitation) use ($learner): bool {
            $mail = $invitation->toMail($learner);

            return $invitation->invitedBy === 'Head Admin'
                && str_contains($mail->actionUrl, '/invitation/'.$learner->id)
                && str_contains($mail->actionUrl, 'signature=');
        });
    }

    public function test_learner_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($this->admin)
            ->post(route('admin.learners.store'), ['name' => 'Someone', 'email' => 'taken@example.com'])
            ->assertSessionHasErrors(['email' => 'Someone with this email already has an account.']);
    }

    public function test_learner_is_still_added_when_the_email_cannot_be_sent(): void
    {
        Notification::shouldReceive('send')->andThrow(new RuntimeException('SMTP down'));

        $this->actingAs($this->admin)
            ->post(route('admin.learners.store'), ['name' => 'Rahim Learner', 'email' => 'rahim@example.com'])
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('users', ['email' => 'rahim@example.com']);
    }

    public function test_invited_learner_sets_a_password_and_is_logged_in(): void
    {
        Notification::fake();
        $learner = $this->inviteLearner();
        $link = $learner->invitationUrl();

        $this->get($link)->assertOk()->assertSee('Welcome, Rahim Learner!');

        $this->post($link, ['password' => 'my-new-password', 'password_confirmation' => 'my-new-password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($learner);
        $learner->refresh();
        $this->assertFalse($learner->hasPendingInvitation());
        $this->assertTrue(Hash::check('my-new-password', $learner->password));
    }

    public function test_invitation_links_cannot_be_reused_or_tampered_with(): void
    {
        Notification::fake();
        $learner = $this->inviteLearner();
        $link = $learner->invitationUrl();

        $this->get(route('invitation.show', $learner))->assertForbidden();

        $this->post($link, ['password' => 'my-new-password', 'password_confirmation' => 'my-new-password']);
        auth()->logout();

        $this->post($link, ['password' => 'attacker-password', 'password_confirmation' => 'attacker-password'])
            ->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('my-new-password', $learner->fresh()->password));
    }

    public function test_invitation_links_expire(): void
    {
        Notification::fake();
        $learner = $this->inviteLearner();
        $link = $learner->invitationUrl();

        $this->travel(User::INVITATION_VALID_DAYS + 1)->days();

        $this->get($link)->assertForbidden();
    }

    public function test_admin_can_resend_a_pending_invitation(): void
    {
        Notification::fake();
        $learner = $this->inviteLearner();

        $this->actingAs($this->admin)
            ->post(route('admin.learners.invitation', $learner))
            ->assertRedirect(route('admin.learners.show', $learner));

        Notification::assertSentToTimes($learner, LearnerInvitation::class, 2);
    }

    public function test_learners_cannot_add_learners(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('admin.learners.store'), ['name' => 'Sneaky', 'email' => 'sneaky@example.com'])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com']);
    }
}
