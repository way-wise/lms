<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_another_admin_without_sending_email(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.admins.store'), [
            'name' => 'Second Admin',
            'email' => 'second@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertRedirect(route('admin.admins.index'));

        $newAdmin = User::where('email', 'second@example.com')->firstOrFail();
        $this->assertTrue($newAdmin->isAdmin());
        $this->assertNotNull($newAdmin->email_verified_at);
        $this->assertTrue(Hash::check('secret-password', $newAdmin->password));
        Notification::assertNothingSent();

        $this->actingAs($admin)->get(route('admin.admins.index'))->assertOk()->assertSee('second@example.com');
    }

    public function test_new_admin_can_log_in_to_the_admin_area(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.admins.store'), [
            'name' => 'Second Admin',
            'email' => 'second@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);
        auth()->logout();

        $this->post('/login', ['email' => 'second@example.com', 'password' => 'secret-password'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_admin_email_must_be_unique_and_password_confirmed(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'taken@example.com']);

        $this->actingAs($admin)->post(route('admin.admins.store'), [
            'name' => 'Duplicate',
            'email' => 'taken@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'different-password',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_learners_cannot_create_admins(): void
    {
        $this->actingAs(User::factory()->create())->post(route('admin.admins.store'), [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com']);
    }
}
