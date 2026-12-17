<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CourseDayRequest;
use App\Models\Course;
use App\Models\CourseDay;
use App\ResourceType;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CourseDayController extends Controller
{
    /**
     * Edit a day's title, question and resources.
     */
    public function edit(Course $course, CourseDay $day): View
    {
        $day->load('resources');
        $course->load('days:id,course_id,day_number');

        return view('admin.days.edit', [
            'course' => $course,
            'day' => $day,
            'resourceTypes' => ResourceType::cases(),
        ]);
    }

    /**
     * Save the day's title and question.
     */
    public function update(CourseDayRequest $request, Course $course, CourseDay $day): RedirectResponse
    {
        $day->update($request->validated());

        return redirect()->route('admin.courses.days.edit', [$course, $day])
            ->with('status', "Day {$day->day_number} saved.");
    }
}
