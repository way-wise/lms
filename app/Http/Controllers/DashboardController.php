<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the learner dashboard, or send admins to the admin area.
     */
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $enrollments = $user->enrollments()
            ->with(['course', 'submissions.courseDay:id,day_number'])
            ->latest()
            ->get();

        $activeEnrollments = $enrollments->reject->isCompleted()->values();

        $availableCourses = Course::published()
            ->whereNotIn('id', $enrollments->pluck('course_id'))
            ->latest()
            ->get();

        return view('dashboard', [
            'enrollments' => $enrollments,
            'continueEnrollment' => $activeEnrollments->first(),
            'availableCourses' => $availableCourses,
            'stats' => [
                'active' => $activeEnrollments->count(),
                'daysCompleted' => $enrollments->sum(fn ($enrollment) => $enrollment->completedDaysCount()),
                'coursesCompleted' => $enrollments->filter->isCompleted()->count(),
            ],
        ]);
    }
}
