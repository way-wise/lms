<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CourseRequest;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CourseController extends Controller
{
    /**
     * List all courses.
     */
    public function index(): View
    {
        return view('admin.courses.index', [
            'courses' => Course::withCount(['enrollments', 'days'])->latest()->paginate(15),
        ]);
    }

    /**
     * Show the form for creating a course.
     */
    public function create(): View
    {
        return view('admin.courses.create', ['course' => new Course(['duration_days' => 30])]);
    }

    /**
     * Create a course together with its Day 1 … Day N.
     */
    public function store(CourseRequest $request): RedirectResponse
    {
        $course = DB::transaction(function () use ($request): Course {
            $course = new Course($request->validated());
            $course->slug = Course::uniqueSlugFor($course->title);
            $course->is_published = $request->boolean('is_published');
            $course->creator()->associate($request->user());
            $course->save();

            $course->syncDays();

            return $course;
        });

        return redirect()->route('admin.courses.show', $course)
            ->with('status', "Course created with {$course->duration_days} days. Add resources and a question to each day.");
    }

    /**
     * Show the course with its days.
     */
    public function show(Course $course): View
    {
        $course->loadCount('enrollments');
        $course->load(['days' => fn ($query) => $query->withCount(['resources', 'submissions'])]);

        return view('admin.courses.show', ['course' => $course]);
    }

    /**
     * Show the form for editing a course.
     */
    public function edit(Course $course): View
    {
        return view('admin.courses.edit', ['course' => $course]);
    }

    /**
     * Update the course and add or remove days to match its duration.
     */
    public function update(CourseRequest $request, Course $course): RedirectResponse
    {
        DB::transaction(function () use ($request, $course): void {
            $course->fill($request->validated());
            $course->is_published = $request->boolean('is_published');
            $course->save();

            $course->syncDays();
        });

        return redirect()->route('admin.courses.show', $course)->with('status', 'Course updated.');
    }

    /**
     * Delete the course and everything in it.
     */
    public function destroy(Course $course): RedirectResponse
    {
        DB::transaction(function () use ($course): void {
            $course->days()->get()->each->delete();

            $course->delete();
        });

        return redirect()->route('admin.courses.index')->with('status', 'Course deleted.');
    }
}
