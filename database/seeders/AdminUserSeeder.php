<?php

namespace Database\Seeders;

use App\Models\User;
use App\UserRole;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Create the initial admin account. Safe to run on every deploy: an existing
     * account keeps its password and is only (re)promoted to admin.
     */
    public function run(): void
    {
        $user = User::firstOrNew(['email' => config('lms.admin.email')]);

        if (! $user->exists) {
            $user->name = config('lms.admin.name');
            $user->password = config('lms.admin.password');
            $user->email_verified_at = now();
        }

        $user->role = UserRole::Admin;
        $user->save();
    }
}
