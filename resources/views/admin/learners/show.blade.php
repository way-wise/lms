<x-app-layout>
    <x-slot name="title">{{ $learner->name }}</x-slot>

    <x-slot name="header">
        <a href="{{ route('admin.learners.index') }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; {{ __('Learners') }}</a>
        <div class="mt-2 flex flex-wrap items-center gap-4">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-indigo-100 text-lg font-semibold text-indigo-700">
                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($learner->name, 0, 1)) }}
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $learner->name }}</h1>
                    <x-learner-status :last-activity-at="$lastActivityAt" :completed="$learner->enrollments->isNotEmpty() && $learner->enrollments->every->isCompleted()" :pending="$learner->hasPendingInvitation()" />
                </div>
                <p class="text-sm text-slate-500">
                    {{ $learner->email }} · {{ __('Joined :date', ['date' => $learner->created_at->format('M j, Y')]) }}
                    · {{ $lastActivityAt ? __('Last answer :time', ['time' => $lastActivityAt->diffForHumans()]) : __('No answers yet') }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-10">
        @if ($learner->hasPendingInvitation())
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4">
                <div class="text-sm text-rose-800">
                    <p class="font-semibold">{{ __('Invitation pending') }}</p>
                    <p>{{ __('Invited :time. The learner has not set a password yet. Links expire after :days days.', ['time' => $learner->invited_at->diffForHumans(), 'days' => \App\Models\User::INVITATION_VALID_DAYS]) }}</p>
                </div>
                <form method="POST" action="{{ route('admin.learners.invitation', $learner) }}">
                    @csrf
                    <x-secondary-button type="submit">{{ __('Resend invitation') }}</x-secondary-button>
                </form>
            </div>
        @endif

        @forelse ($learner->enrollments as $enrollment)
            @php
                $course = $enrollment->course;
                $currentDay = $enrollment->currentDayNumber();
                $completedDays = $enrollment->completedDayNumbers()->flip();
            @endphp

            <section class="space-y-5">
                <x-card class="p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <a href="{{ route('admin.courses.show', $course) }}" class="text-lg font-semibold text-slate-900 hover:text-indigo-600">{{ $course->title }}</a>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ __('Started :date', ['date' => $enrollment->created_at->format('M j, Y')]) }}
                                @if ($enrollment->completed_at)
                                    · {{ __('Completed :date', ['date' => $enrollment->completed_at->format('M j, Y')]) }}
                                @endif
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-2xl font-semibold text-slate-900">{{ $enrollment->progressPercent() }}%</p>
                            <p class="text-sm text-slate-500">
                                {{ __(':done of :total days', ['done' => $enrollment->completedDaysCount(), 'total' => $course->duration_days]) }}
                                @if ($currentDay) · {{ __('on Day :day', ['day' => $currentDay]) }} @endif
                            </p>
                        </div>
                    </div>
                    <x-progress-bar class="mt-4" :percent="$enrollment->progressPercent()" />

                    <div class="mt-5 flex flex-wrap gap-1.5">
                        @foreach ($course->days as $day)
                            @php
                                $isDone = $completedDays->has($day->day_number);
                                $isCurrent = $day->day_number === $currentDay;
                            @endphp
                            <span title="{{ __('Day :day', ['day' => $day->day_number]) }} · {{ $day->title }}"
                                  class="flex h-8 w-8 items-center justify-center rounded-lg text-xs font-semibold
                                         {{ $isDone ? 'bg-emerald-500 text-white' : ($isCurrent ? 'bg-indigo-600 text-white ring-2 ring-indigo-200' : 'bg-slate-100 text-slate-400') }}">
                                {{ $day->day_number }}
                            </span>
                        @endforeach
                    </div>
                </x-card>

                <div>
                    <h2 class="font-semibold text-slate-900">{{ __('Answers') }}</h2>
                    <div class="mt-3 space-y-3">
                        @forelse ($enrollment->submissions as $submission)
                            <x-card class="p-5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <x-badge tone="indigo">{{ __('Day :day', ['day' => $submission->courseDay->day_number]) }}</x-badge>
                                        <span class="font-medium text-slate-800 truncate">{{ $submission->courseDay->title }}</span>
                                    </div>
                                    <span class="text-xs text-slate-400">{{ $submission->created_at->format('M j, Y · g:i A') }}</span>
                                </div>
                                @if ($submission->courseDay->question)
                                    <p class="mt-3 text-sm font-medium text-slate-500">{{ $submission->courseDay->question }}</p>
                                @endif
                                <p class="mt-2 whitespace-pre-line text-slate-700">{{ $submission->answer ?: __('Marked as complete.') }}</p>
                            </x-card>
                        @empty
                            <x-card class="border-dashed p-6 text-center text-sm text-slate-500">{{ __('No answers submitted for this course yet.') }}</x-card>
                        @endforelse
                    </div>
                </div>
            </section>
        @empty
            <x-card class="border-dashed p-10 text-center text-sm text-slate-500">
                {{ $learner->hasPendingInvitation() ? __('Courses will appear here once the learner activates their account.') : __("This learner hasn't opened a course yet.") }}
            </x-card>
        @endforelse
    </div>
</x-app-layout>
