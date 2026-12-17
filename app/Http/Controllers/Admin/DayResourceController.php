<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DayResourceRequest;
use App\Models\CourseDay;
use App\Models\DayResource;
use App\ResourceType;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DayResourceController extends Controller
{
    /**
     * Add a resource to a day.
     */
    public function store(DayResourceRequest $request, CourseDay $courseDay): RedirectResponse
    {
        $resource = new DayResource([
            'position' => ((int) $courseDay->resources()->max('position')) + 1,
        ]);

        $this->fillFromRequest($resource, $request);
        $courseDay->resources()->save($resource);

        return $this->backToDay($courseDay, 'Resource added.');
    }

    /**
     * Show the form for editing a resource.
     */
    public function edit(DayResource $dayResource): View
    {
        $dayResource->load('courseDay.course');

        return view('admin.resources.edit', [
            'resource' => $dayResource,
            'day' => $dayResource->courseDay,
            'course' => $dayResource->courseDay->course,
            'resourceTypes' => ResourceType::cases(),
        ]);
    }

    /**
     * Update a resource.
     */
    public function update(DayResourceRequest $request, DayResource $dayResource): RedirectResponse
    {
        $this->fillFromRequest($dayResource, $request);
        $dayResource->save();

        return $this->backToDay($dayResource->courseDay, 'Resource updated.');
    }

    /**
     * Remove a resource (and its uploaded file).
     */
    public function destroy(DayResource $dayResource): RedirectResponse
    {
        $day = $dayResource->courseDay;

        $dayResource->delete();

        return $this->backToDay($day, 'Resource removed.');
    }

    /**
     * Copy the fields that belong to the chosen type and clear the rest.
     */
    private function fillFromRequest(DayResource $resource, DayResourceRequest $request): void
    {
        $type = $request->resourceType();

        $resource->type = $type;
        $resource->title = $request->string('title')->toString();
        $resource->body = $type === ResourceType::RichText ? $request->input('body') : null;
        $resource->url = in_array($type, [ResourceType::Youtube, ResourceType::Link], true) ? $request->input('url') : null;

        if ($type !== ResourceType::Pdf) {
            $resource->deleteStoredFile();
            $resource->file_path = null;
            $resource->file_name = null;

            return;
        }

        if ($request->hasFile('file')) {
            $resource->deleteStoredFile();
            $resource->file_path = $request->file('file')->store('course-resources');
            $resource->file_name = $request->file('file')->getClientOriginalName();
        }
    }

    private function backToDay(CourseDay $day, string $status): RedirectResponse
    {
        return redirect()
            ->route('admin.courses.days.edit', [$day->course, $day])
            ->with('status', $status);
    }
}
