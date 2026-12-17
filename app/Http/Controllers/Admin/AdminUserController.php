<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminUserRequest;
use App\Models\User;
use App\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    /**
     * List administrator accounts.
     */
    public function index(): View
    {
        return view('admin.admins.index', [
            'admins' => User::where('role', UserRole::Admin)->orderBy('name')->get(),
        ]);
    }

    /**
     * Show the form for creating an administrator.
     */
    public function create(): View
    {
        return view('admin.admins.create');
    }

    /**
     * Create an administrator account. No email is sent: share the
     * credentials with the new admin yourself.
     */
    public function store(StoreAdminUserRequest $request): RedirectResponse
    {
        $admin = new User($request->safe()->only(['name', 'email', 'password']));
        $admin->role = UserRole::Admin;
        $admin->email_verified_at = now();
        $admin->save();

        return redirect()->route('admin.admins.index')
            ->with('status', "Admin account created for {$admin->email}. Share the password with them securely.");
    }
}
