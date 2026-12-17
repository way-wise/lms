<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class InvitationController extends Controller
{
    /**
     * Show the form where an invited learner chooses a password.
     */
    public function show(Request $request, User $user): View|RedirectResponse
    {
        if (! $user->hasPendingInvitation()) {
            return redirect()->route('login')->with('status', 'Your account is already set up. Please log in.');
        }

        return view('auth.accept-invitation', [
            'user' => $user,
            'action' => $request->fullUrl(),
        ]);
    }

    /**
     * Save the password, activate the account and log the learner in.
     */
    public function store(Request $request, User $user): RedirectResponse
    {
        if (! $user->hasPendingInvitation()) {
            return redirect()->route('login')->with('status', 'Your account is already set up. Please log in.');
        }

        $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->password = $request->string('password')->toString();
        $user->email_verified_at = now();
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Welcome! Your account is ready.');
    }
}
