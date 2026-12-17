<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseController extends Controller
{
    /**
     * Show the course overview with the learner's day-by-day progress.
     */
    public function show(Request $request, Course $course): View
    {
        $user = $request->user();

        abort_unless($course->is_published || $user->isAdmin(), 404);

        $course->load(['days' => fn ($query) => $query->withCount('resources')]);

        $enrollment = $user->enrollmentFor($course);
        $enrollment?->setRelation('course', $course);

        return view('courses.show', [
            'course' => $course,
            'enrollment' => $enrollment,
            'completedDayNumbers' => $enrollment?->completedDayNumbers()->flip() ?? collect(),
            'currentDayNumber' => $enrollment?->currentDayNumber(),
        ]);
    }
}
