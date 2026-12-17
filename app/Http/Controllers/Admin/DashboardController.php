<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\DaySubmission;
use App\Models\User;
use App\UserRole;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the admin overview.
     */
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'courses' => Course::count(),
                'publishedCourses' => Course::published()->count(),
                'learners' => User::where('role', UserRole::Learner)->count(),
                'submissions' => DaySubmission::count(),
            ],
            'courses' => Course::withCount(['enrollments', 'days'])->latest()->take(5)->get(),
            'recentSubmissions' => DaySubmission::with(['enrollment.user', 'courseDay.course'])
                ->latest()
                ->take(8)
                ->get(),
        ]);
    }
}
