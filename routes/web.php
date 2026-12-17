<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseDayController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DayResourceFileController;
use App\Http\Controllers\DaySubmissionController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/courses/{course}', [CourseController::class, 'show'])->name('courses.show');

    Route::scopeBindings()->group(function () {
        Route::get('/courses/{course}/days/{day:day_number}', [CourseDayController::class, 'show'])
            ->name('courses.days.show');
        Route::post('/courses/{course}/days/{day:day_number}/submission', [DaySubmissionController::class, 'store'])
            ->name('courses.days.submit');
    });

    Route::get('/resources/{dayResource}/file', DayResourceFileController::class)->name('resources.file');
});

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::resource('courses', Admin\CourseController::class);

    Route::resource('admins', Admin\AdminUserController::class)->only(['index', 'create', 'store']);

    Route::get('/learners', [Admin\LearnerController::class, 'index'])->name('learners.index');
    Route::get('/learners/create', [Admin\LearnerController::class, 'create'])->name('learners.create');
    Route::post('/learners', [Admin\LearnerController::class, 'store'])->name('learners.store');
    Route::get('/learners/{learner}', [Admin\LearnerController::class, 'show'])->name('learners.show');
    Route::post('/learners/{learner}/invitation', [Admin\LearnerController::class, 'resendInvitation'])->name('learners.invitation');

    Route::get('/reminders', [Admin\ReminderController::class, 'create'])->name('reminders.create');
    Route::post('/reminders', [Admin\ReminderController::class, 'store'])->name('reminders.store');

    Route::scopeBindings()->group(function () {
        Route::get('/courses/{course}/days/{day:day_number}/edit', [Admin\CourseDayController::class, 'edit'])
            ->name('courses.days.edit');
        Route::put('/courses/{course}/days/{day:day_number}', [Admin\CourseDayController::class, 'update'])
            ->name('courses.days.update');
    });

    Route::get('/courses/{course}/submissions', [Admin\SubmissionController::class, 'index'])
        ->name('courses.submissions');

    Route::post('/days/{courseDay}/resources', [Admin\DayResourceController::class, 'store'])->name('resources.store');
    Route::get('/resources/{dayResource}/edit', [Admin\DayResourceController::class, 'edit'])->name('resources.edit');
    Route::put('/resources/{dayResource}', [Admin\DayResourceController::class, 'update'])->name('resources.update');
    Route::delete('/resources/{dayResource}', [Admin\DayResourceController::class, 'destroy'])->name('resources.destroy');
});

require __DIR__.'/auth.php';
