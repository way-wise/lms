<?php

namespace App\Http\Controllers;

use App\Models\DayResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DayResourceFileController extends Controller
{
    /**
     * Stream an uploaded PDF to admins and to learners who have unlocked its day.
     */
    public function __invoke(Request $request, DayResource $dayResource): StreamedResponse
    {
        abort_unless($dayResource->file_path, 404);

        $user = $request->user();
        $day = $dayResource->courseDay()->with('course')->firstOrFail();

        if (! $user->isAdmin()) {
            $enrollment = $user->enrollmentFor($day->course);
            $enrollment?->setRelation('course', $day->course);

            abort_unless($day->course->is_published && $enrollment?->hasUnlocked($day), 403);
        }

        abort_unless(Storage::disk()->exists($dayResource->file_path), 404);

        return Storage::disk()->response(
            $dayResource->file_path,
            $dayResource->file_name ?? 'resource.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }
}
