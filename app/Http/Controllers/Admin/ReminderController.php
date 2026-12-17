<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SendReminderRequest;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Reminder;
use App\Models\User;
use App\Notifications\LearnerReminder;
use App\UserRole;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class ReminderController extends Controller
{
    /**
     * Learners count as lagging after this many days without an answer.
     */
    public const DEFAULT_QUIET_DAYS = 3;

    public const MAX_QUIET_DAYS = 60;

    public const DEFAULT_SUBJECT = 'Your next day in {course} is waiting';

    public const DEFAULT_BODY = "Hi {name},\n\nWe noticed you haven't answered a question in {course} for {days_inactive} days. Day {day} is ready for you, and it only takes a few minutes to keep your progress going.\n\nSee you inside!";

    /**
     * Show the lagging learners of a course and the reminder form.
     */
    public function create(Request $request): View
    {
        $courses = Course::published()->orderBy('title')->get(['id', 'title', 'slug', 'duration_days']);

        $course = $courses->firstWhere('id', $request->integer('course')) ?? $courses->first();

        $quietDays = max(0, min(self::MAX_QUIET_DAYS, $request->integer('days', self::DEFAULT_QUIET_DAYS)));

        $unfinishedEnrollments = $course ? $this->unfinishedEnrollments($course) : new Collection;
        $cutoff = now()->subDays($quietDays);
        $laggingEnrollments = $unfinishedEnrollments
            ->filter(fn (Enrollment $enrollment): bool => $this->lastSeenAt($enrollment)->lte($cutoff))
            ->sortBy(fn (Enrollment $enrollment) => $this->lastSeenAt($enrollment))
            ->values();

        $lastRemindedAt = DB::table('reminder_recipients')
            ->join('reminders', 'reminders.id', '=', 'reminder_recipients.reminder_id')
            ->when($course, fn ($query) => $query->where('reminders.course_id', $course->id))
            ->whereIn('reminder_recipients.user_id', $laggingEnrollments->pluck('user_id'))
            ->where('reminder_recipients.delivered', true)
            ->groupBy('reminder_recipients.user_id')
            ->selectRaw('reminder_recipients.user_id, max(reminder_recipients.created_at) as reminded_at')
            ->pluck('reminded_at', 'user_id');

        return view('admin.reminders.create', [
            'courses' => $courses,
            'course' => $course,
            'quietDays' => $quietDays,
            'laggingEnrollments' => $laggingEnrollments,
            'lastRemindedAt' => $lastRemindedAt,
            'excluded' => $course ? $this->excludedCounts($course, $unfinishedEnrollments->count() - $laggingEnrollments->count()) : [],
            'recentReminders' => Reminder::with(['course:id,title', 'sender:id,name'])->latest()->take(5)->get(),
        ]);
    }

    /**
     * Email the written reminder to each selected learner, filling the placeholders per learner.
     */
    public function store(SendReminderRequest $request): RedirectResponse
    {
        $course = Course::findOrFail($request->integer('course_id'));
        $subject = $request->string('subject')->trim()->toString();
        $body = $request->string('body')->trim()->toString();

        $enrollments = $course->enrollments()
            ->whereIn('user_id', $request->input('learner_ids'))
            ->with(['user', 'course', 'submissions.courseDay:id,day_number'])
            ->withMax('submissions as last_answer_at', 'created_at')
            ->get();

        $reminder = new Reminder(['course_id' => $course->id, 'subject' => $subject, 'body' => $body]);
        $reminder->sent_by = $request->user()->id;
        $reminder->save();

        $delivered = [];

        foreach ($enrollments as $enrollment) {
            $dayNumber = $enrollment->currentDayNumber() ?? $course->duration_days;
            $values = [
                'name' => $enrollment->user->name,
                'course' => $course->title,
                'day' => $dayNumber,
                'days_inactive' => $this->daysInactive($enrollment),
            ];

            try {
                $enrollment->user->notify(new LearnerReminder(
                    Reminder::personalize($subject, $values),
                    Reminder::personalize($body, $values),
                    __('Continue Day :day', ['day' => $dayNumber]),
                    $course->days()->where('day_number', $dayNumber)->exists()
                        ? route('courses.days.show', [$course, $dayNumber])
                        : route('courses.show', $course),
                ));
                $delivered[$enrollment->user_id] = ['delivered' => true];
            } catch (Throwable $exception) {
                report($exception);
                $delivered[$enrollment->user_id] = ['delivered' => false];
            }
        }

        $reminder->recipients()->attach($delivered);

        $sentCount = collect($delivered)->where('delivered', true)->count();
        $failedCount = count($delivered) - $sentCount;
        $reminder->update(['sent_count' => $sentCount, 'failed_count' => $failedCount]);

        $redirect = redirect()->route('admin.reminders.create', ['course' => $course->id]);

        if ($failedCount > 0) {
            return $redirect->with('warning', trans_choice(
                ':sent reminder sent, but :failed could not be delivered. Check the mail settings and try again.|:sent reminders sent, but :failed could not be delivered. Check the mail settings and try again.',
                $sentCount,
                ['sent' => $sentCount, 'failed' => $failedCount],
            ));
        }

        return $redirect->with('status', trans_choice(
            'Reminder emailed to :count learner.|Reminder emailed to :count learners.',
            $sentCount,
            ['count' => $sentCount],
        ));
    }

    /**
     * Unfinished enrollments of learners who have set up their account.
     *
     * @return Collection<int, Enrollment>
     */
    private function unfinishedEnrollments(Course $course): Collection
    {
        return $course->enrollments()
            ->whereNull('completed_at')
            ->whereHas('user', function ($query): void {
                $query->where('role', UserRole::Learner)
                    ->where(fn ($query) => $query->whereNull('invited_at')->orWhereNotNull('email_verified_at'));
            })
            ->with(['user', 'course', 'submissions.courseDay:id,day_number'])
            ->withMax('submissions as last_answer_at', 'created_at')
            ->get();
    }

    /**
     * Why the other learners are not in the list, so an empty list explains itself.
     *
     * @return array{recently_active: int, finished: int, not_opened: int, pending: int}
     */
    private function excludedCounts(Course $course, int $recentlyActive): array
    {
        $learners = User::query()->where('role', UserRole::Learner);
        $isPending = fn ($query) => $query->whereNotNull('invited_at')->whereNull('email_verified_at');

        return [
            'recently_active' => $recentlyActive,
            'finished' => $course->enrollments()->whereNotNull('completed_at')
                ->whereHas('user', fn ($query) => $query->where('role', UserRole::Learner))->count(),
            'not_opened' => (clone $learners)
                ->whereNot($isPending)
                ->whereDoesntHave('enrollments', fn ($query) => $query->where('course_id', $course->id))
                ->count(),
            'pending' => (clone $learners)->where($isPending)->count(),
        ];
    }

    private function lastSeenAt(Enrollment $enrollment): Carbon
    {
        return Carbon::parse($enrollment->last_answer_at ?? $enrollment->created_at);
    }

    private function daysInactive(Enrollment $enrollment): int
    {
        return (int) $this->lastSeenAt($enrollment)->diffInDays(now());
    }
}
