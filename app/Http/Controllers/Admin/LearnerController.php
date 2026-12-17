<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\UserRole;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
}
