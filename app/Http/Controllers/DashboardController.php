<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the learner dashboard, or send admins to the admin area. Learners
     * are enrolled in every published course, including ones added later.
     */
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $user->enrollInPublishedCourses();

        $enrollments = $user->enrollments()
            ->whereHas('course', fn ($query) => $query->published())
            ->with(['course', 'submissions.courseDay:id,day_number'])
            ->latest()
            ->get();

        $activeEnrollments = $enrollments->reject->isCompleted()->values();

        return view('dashboard', [
            'enrollments' => $enrollments,
            'continueEnrollment' => $activeEnrollments->first(),
            'stats' => [
                'active' => $activeEnrollments->count(),
                'daysCompleted' => $enrollments->sum(fn ($enrollment) => $enrollment->completedDaysCount()),
                'coursesCompleted' => $enrollments->filter->isCompleted()->count(),
            ],
        ]);
    }
}
