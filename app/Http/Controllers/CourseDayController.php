<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseDay;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseDayController extends Controller
{
    /**
     * Show a day's resources and question, if the learner has unlocked it.
     */
    public function show(Request $request, Course $course, CourseDay $day): View|RedirectResponse
    {
        $user = $request->user();

        abort_unless($course->is_published || $user->isAdmin(), 404);

        $enrollment = $user->enrollmentFor($course);
        $enrollment?->setRelation('course', $course);

        if (! $user->isAdmin()) {
            if (! $enrollment) {
                return redirect()->route('courses.show', $course)
                    ->with('warning', 'Enroll in this course to start learning.');
            }

            if (! $enrollment->hasUnlocked($day)) {
                return redirect()->route('courses.show', $course)
                    ->with('warning', "Day {$day->day_number} is locked. Finish Day {$enrollment->currentDayNumber()} first.");
            }
        }

        $day->load('resources');
        $course->load('days:id,course_id,day_number,title');

        return view('courses.day', [
            'course' => $course,
            'day' => $day,
            'enrollment' => $enrollment,
            'submission' => $enrollment?->submissions()->where('course_day_id', $day->id)->first(),
            'completedDayNumbers' => $enrollment?->completedDayNumbers()->flip() ?? collect(),
            'currentDayNumber' => $enrollment?->currentDayNumber(),
            'isPreview' => $user->isAdmin() && ! $enrollment,
        ]);
    }
}
