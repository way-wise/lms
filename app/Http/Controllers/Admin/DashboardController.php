<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\DaySubmission;
use App\Models\User;
use App\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Number of days shown in the activity chart.
     */
    public const ACTIVITY_DAYS = 30;

    /**
     * Show the admin overview.
     */
    public function __invoke(Request $request): View
    {
        $publishedCourses = Course::published()->with('days:id,course_id,day_number,title')->latest()->get();
        $progressCourse = $publishedCourses->firstWhere('id', $request->integer('course')) ?? $publishedCourses->first();

        return view('admin.dashboard', [
            'stats' => [
                'courses' => Course::count(),
                'publishedCourses' => $publishedCourses->count(),
                'learners' => User::where('role', UserRole::Learner)->count(),
                'submissions' => DaySubmission::count(),
            ],
            'dailyAnswers' => $this->dailyAnswers(),
            'learnerStatuses' => $this->learnerStatuses(),
            'publishedCourses' => $publishedCourses,
            'progressCourse' => $progressCourse,
            'dayReach' => $progressCourse ? $this->dayReach($progressCourse) : collect(),
            'courses' => Course::withCount(['enrollments', 'days'])->latest()->take(5)->get(),
            'recentSubmissions' => DaySubmission::with(['enrollment.user', 'courseDay.course'])
                ->latest()
                ->take(30)
                ->get(),
        ]);
    }

    /**
     * Answers submitted on each of the last 30 days, oldest first.
     *
     * @return Collection<int, array{date: Carbon, count: int}>
     */
    private function dailyAnswers(): Collection
    {
        $start = now()->startOfDay()->subDays(self::ACTIVITY_DAYS - 1);

        $countsByDate = DaySubmission::where('created_at', '>=', $start)
            ->pluck('created_at')
            ->countBy(fn (Carbon $createdAt): string => $createdAt->toDateString());

        return collect(range(0, self::ACTIVITY_DAYS - 1))->map(function (int $offset) use ($start, $countsByDate): array {
            $date = $start->copy()->addDays($offset);

            return ['date' => $date, 'count' => $countsByDate->get($date->toDateString(), 0)];
        });
    }

    /**
     * How many learners are in each status, using the same rules as the learners list.
     *
     * @return array<string, int>
     */
    private function learnerStatuses(): array
    {
        $learners = User::where('role', UserRole::Learner)
            ->with('enrollments:id,user_id,completed_at')
            ->withMax('daySubmissions as last_activity_at', 'day_submissions.created_at')
            ->get(['id', 'invited_at', 'email_verified_at']);

        $activeSince = now()->subDays(User::ACTIVE_WITHIN_DAYS);

        $statuses = $learners->countBy(function (User $learner) use ($activeSince): string {
            return match (true) {
                $learner->hasPendingInvitation() => 'pending',
                $learner->enrollments->isNotEmpty() && $learner->enrollments->every(fn ($enrollment) => $enrollment->completed_at !== null) => 'completed',
                $learner->last_activity_at === null => 'not_started',
                Carbon::parse($learner->last_activity_at)->gte($activeSince) => 'active',
                default => 'inactive',
            };
        });

        return [
            'Active' => $statuses->get('active', 0),
            'Inactive' => $statuses->get('inactive', 0),
            'Not started' => $statuses->get('not_started', 0),
            'Completed' => $statuses->get('completed', 0),
            'Invitation pending' => $statuses->get('pending', 0),
        ];
    }

    /**
     * For each day of the course, how many learners have answered it.
     *
     * @return Collection<int, array{day: int, title: string, count: int}>
     */
    private function dayReach(Course $course): Collection
    {
        $answersByDay = DaySubmission::query()
            ->whereIn('course_day_id', $course->days->pluck('id'))
            ->selectRaw('course_day_id, count(*) as learners')
            ->groupBy('course_day_id')
            ->pluck('learners', 'course_day_id');

        return $course->days->map(fn ($day): array => [
            'day' => $day->day_number,
            'title' => $day->title,
            'count' => (int) $answersByDay->get($day->id, 0),
        ]);
    }
}
