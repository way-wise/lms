<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    /**
     * Enroll the current learner in a published course.
     */
    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->is_published, 404);

        $request->user()->enrollments()->firstOrCreate(['course_id' => $course->id]);

        return redirect()
            ->route('courses.days.show', [$course, 1])
            ->with('status', "You're enrolled! Let's start with Day 1.");
    }
}
