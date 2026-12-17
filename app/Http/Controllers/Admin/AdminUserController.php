<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminUserRequest;
use App\Models\User;
use App\Notifications\AdminAccountCreated;
use App\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Throwable;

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
     * Create an administrator account and email them their login details.
     */
    public function store(StoreAdminUserRequest $request): RedirectResponse
    {
        $admin = new User($request->safe()->only(['name', 'email', 'password']));
        $admin->role = UserRole::Admin;
        $admin->email_verified_at = now();
        $admin->save();

        $redirect = redirect()->route('admin.admins.index');

        try {
            $admin->notify(new AdminAccountCreated($request->user()->name, $request->string('password')->toString()));
        } catch (Throwable $exception) {
            report($exception);

            return $redirect->with('warning', "Admin account created for {$admin->email}, but the email with their login details could not be sent. Check the mail settings and share the details with them yourself.");
        }

        return $redirect->with('status', "Admin account created. Login details were emailed to {$admin->email}.");
    }
}
