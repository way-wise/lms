<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\DaySubmission;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubmissionController extends Controller
{
    /**
     * List learners' answers for a course, optionally for one day.
     */
    public function index(Request $request, Course $course): View
    {
        $course->load('days:id,course_id,day_number,title');

        $dayNumber = $request->integer('day') ?: null;

        $submissions = DaySubmission::query()
            ->whereHas('courseDay', function ($query) use ($course, $dayNumber): void {
                $query->where('course_id', $course->id)
                    ->when($dayNumber, fn ($query) => $query->where('day_number', $dayNumber));
            })
            ->with(['enrollment.user', 'courseDay'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.submissions.index', [
            'course' => $course,
            'submissions' => $submissions,
            'dayNumber' => $dayNumber,
        ]);
    }
}
