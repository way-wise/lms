<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_the_admin_area(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_learners_cannot_access_the_admin_area(): void
    {
        $learner = User::factory()->create();

        $this->actingAs($learner)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($learner)->post(route('admin.courses.store'), [
            'title' => 'Sneaky course',
            'duration_days' => 3,
        ])->assertForbidden();

        $this->assertDatabaseMissing('courses', ['title' => 'Sneaky course']);
    }

    public function test_admins_can_view_the_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_admins_are_sent_from_the_learner_dashboard_to_the_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_new_registrations_are_learners(): void
    {
        $this->post('/register', [
            'name' => 'New Learner',
            'email' => 'learner@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertFalse(User::where('email', 'learner@example.com')->firstOrFail()->isAdmin());
        $this->get(route('dashboard'))->assertOk()->assertSee('My courses');
    }
}
