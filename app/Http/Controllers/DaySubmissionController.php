<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDaySubmissionRequest;
use App\Models\Course;
use App\Models\CourseDay;
use Illuminate\Http\RedirectResponse;

class DaySubmissionController extends Controller
{
    /**
     * Save the learner's answer for a day, which unlocks the next day.
     */
    public function store(StoreDaySubmissionRequest $request, Course $course, CourseDay $day): RedirectResponse
    {
        $enrollment = $request->user()->enrollmentFor($course);

        abort_unless($enrollment && $course->is_published, 403);

        $enrollment->setRelation('course', $course);

        abort_unless($enrollment->hasUnlocked($day), 403);

        $alreadySubmitted = $enrollment->submissions()->where('course_day_id', $day->id)->exists();

        if ($alreadySubmitted) {
            return redirect()->route('courses.days.show', [$course, $day]);
        }

        $enrollment->submissions()->create([
            'course_day_id' => $day->id,
            'answer' => $request->string('answer')->trim()->toString(),
        ]);

        $enrollment->unsetRelation('submissions');

        if ($enrollment->isCompleted()) {
            $enrollment->update(['completed_at' => now()]);

            return redirect()->route('courses.show', $course)
                ->with('status', "Congratulations! You've completed {$course->title}.");
        }

        $nextDayNumber = $enrollment->currentDayNumber();

        return redirect()->route('courses.days.show', [$course, $nextDayNumber])
            ->with('status', "Great work! Day {$day->day_number} is complete — Day {$nextDayNumber} is now unlocked.");
    }
}
