<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLearnerRequest;
use App\Models\User;
use App\Notifications\LearnerInvitation;
use App\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class LearnerController extends Controller
{
    /**
     * List learners with their progress in each course.
     */
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $learners = User::query()
            ->where('role', UserRole::Learner)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->with(['enrollments.course', 'enrollments.submissions.courseDay:id,day_number'])
            ->withCount('daySubmissions')
            ->withMax('daySubmissions as last_activity_at', 'day_submissions.created_at')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.learners.index', [
            'learners' => $learners,
            'search' => $search,
            'totalLearners' => User::where('role', UserRole::Learner)->count(),
        ]);
    }

    /**
     * Show the form for adding a learner.
     */
    public function create(): View
    {
        return view('admin.learners.create');
    }

    /**
     * Add a learner and email them an invitation to set their password.
     */
    public function store(StoreLearnerRequest $request): RedirectResponse
    {
        $learner = new User($request->safe()->only(['name', 'email']));
        $learner->password = Str::password(40);
        $learner->invited_at = now();
        $learner->save();

        return $this->afterInvitation($request, $learner, "{$learner->name} was added");
    }

    /**
     * Email a fresh invitation link to a learner who has not set a password yet.
     */
    public function resendInvitation(Request $request, User $learner): RedirectResponse
    {
        abort_unless($learner->hasPendingInvitation(), 404);

        $learner->forceFill(['invited_at' => now()])->save();

        return $this->afterInvitation($request, $learner, 'A new invitation was prepared');
    }

    /**
     * Show one learner's progress and every answer they submitted.
     */
    public function show(User $learner): View
    {
        abort_if($learner->isAdmin(), 404);

        $learner->load([
            'enrollments' => fn ($query) => $query->latest(),
            'enrollments.course.days:id,course_id,day_number,title,question',
            'enrollments.submissions' => fn ($query) => $query->latest(),
            'enrollments.submissions.courseDay:id,day_number,title,question',
        ]);

        return view('admin.learners.show', [
            'learner' => $learner,
            'lastActivityAt' => $learner->enrollments->flatMap->submissions->max('created_at'),
        ]);
    }

    /**
     * Send the invitation email and report whether it went out.
     */
    private function afterInvitation(Request $request, User $learner, string $done): RedirectResponse
    {
        $redirect = redirect()->route('admin.learners.show', $learner);

        try {
            $learner->notify(new LearnerInvitation($request->user()->name));
        } catch (Throwable $exception) {
            report($exception);

            return $redirect->with('warning', "{$done}, but the invitation email could not be sent. Check the mail settings, then use “Resend invitation”.");
        }

        return $redirect->with('status', "{$done} and an invitation was emailed to {$learner->email}.");
    }
}
