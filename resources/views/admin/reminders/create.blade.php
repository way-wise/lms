<x-app-layout>
    <x-slot name="title">{{ __('Remind lagging learners') }}</x-slot>

    <x-slot name="header">
        <a href="{{ route('admin.learners.index') }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; {{ __('Learners') }}</a>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ __('Remind lagging learners') }}</h1>
        <p class="text-sm text-slate-500">{{ __("Learners who haven't finished the course and haven't answered a question for a while.") }}</p>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        @if (! $course)
            <x-card class="p-10 text-center">
                <p class="font-medium text-slate-900">{{ __('No published courses yet') }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ __('Publish a course to start reminding learners.') }}</p>
            </x-card>
        @else
            <x-card class="p-5">
                <form method="GET" action="{{ route('admin.reminders.create') }}" class="flex flex-wrap items-end gap-4">
                    <div class="min-w-[14rem] flex-1">
                        <x-input-label for="course" :value="__('Course')" />
                        <select id="course" name="course" class="mt-1 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach ($courses as $courseOption)
                                <option value="{{ $courseOption->id }}" @selected($courseOption->is($course))>{{ $courseOption->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="days" :value="__('No answer for at least')" />
                        <div class="mt-1 flex items-center gap-2">
                            <x-text-input id="days" name="days" type="number" min="0" max="{{ \App\Http\Controllers\Admin\ReminderController::MAX_QUIET_DAYS }}" class="w-24 text-sm" :value="$quietDays" />
                            <span class="text-sm text-slate-500">{{ __('days') }}</span>
                        </div>
                    </div>
                    <x-secondary-button type="submit">{{ __('Find learners') }}</x-secondary-button>
                </form>
                <p class="mt-3 text-xs text-slate-500">{{ __('Use 0 days to list everyone who has not finished the course yet.') }}</p>
            </x-card>

            <form method="POST" action="{{ route('admin.reminders.store') }}"
                  x-data="{ selected: @js($laggingEnrollments->pluck('user_id')->map(fn ($id) => (string) $id)->values()), all: @js($laggingEnrollments->pluck('user_id')->map(fn ($id) => (string) $id)->values()) }"
                  class="grid gap-6 lg:grid-cols-5 items-start">
                @csrf
                <input type="hidden" name="course_id" value="{{ $course->id }}">

                <x-card class="overflow-hidden lg:col-span-3">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-4">
                        <div>
                            <h2 class="font-semibold text-slate-900">{{ trans_choice(':count lagging learner|:count lagging learners', $laggingEnrollments->count(), ['count' => $laggingEnrollments->count()]) }}</h2>
                            @php
                                $excludedParts = array_filter([
                                    $excluded['recently_active'] ? trans_choice(':count answered in the last :days days|:count answered in the last :days days', $excluded['recently_active'], ['count' => $excluded['recently_active'], 'days' => $quietDays]) : null,
                                    $excluded['finished'] ? __(':count finished the course', ['count' => $excluded['finished']]) : null,
                                    $excluded['pending'] ? trans_choice(":count hasn't accepted the invitation|:count haven't accepted the invitation", $excluded['pending'], ['count' => $excluded['pending']]) : null,
                                    $excluded['not_opened'] ? trans_choice(":count hasn't logged in to open the course|:count haven't logged in to open the course", $excluded['not_opened'], ['count' => $excluded['not_opened']]) : null,
                                ]);
                            @endphp
                            @if ($excludedParts)
                                <p class="text-xs text-slate-500">{{ __('Not listed:') }} {{ implode(' · ', $excludedParts) }}</p>
                            @endif
                        </div>
                        @if ($laggingEnrollments->isNotEmpty())
                            <label class="flex items-center gap-2 text-sm text-slate-600">
                                <input type="checkbox" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                       :checked="selected.length === all.length"
                                       @change="selected = $event.target.checked ? [...all] : []">
                                {{ __('Select all') }}
                            </label>
                        @endif
                    </div>

                    @if ($laggingEnrollments->isEmpty())
                        <div class="px-6 py-12 text-center">
                            <p class="font-medium text-slate-900">{{ __('Everyone is on track 🎉') }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ __('No learner in this course has been quiet for :days days or more.', ['days' => $quietDays]) }}</p>
                            @if ($quietDays > 0 && $excluded['recently_active'] > 0)
                                <a href="{{ route('admin.reminders.create', ['course' => $course->id, 'days' => 0]) }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-500">{{ __('Show everyone who hasn’t finished') }} &rarr;</a>
                            @endif
                        </div>
                    @else
                        <ul class="divide-y divide-slate-100 max-h-[32rem] overflow-y-auto overscroll-contain">
                            @foreach ($laggingEnrollments as $enrollment)
                                @php
                                    $lastSeen = \Illuminate\Support\Carbon::parse($enrollment->last_answer_at ?? $enrollment->created_at);
                                    $remindedAt = $lastRemindedAt[$enrollment->user_id] ?? null;
                                @endphp
                                <li>
                                    <label class="flex cursor-pointer items-start gap-4 px-6 py-4 hover:bg-slate-50/60">
                                        <input type="checkbox" name="learner_ids[]" value="{{ $enrollment->user_id }}" x-model="selected"
                                               class="mt-1 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                        <span class="min-w-0 flex-1">
                                            <span class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="font-medium text-slate-900">{{ $enrollment->user->name }}</span>
                                                <x-badge tone="amber">{{ $enrollment->last_answer_at ? __('Quiet :days days', ['days' => (int) $lastSeen->diffInDays(now())]) : __('Not started') }}</x-badge>
                                            </span>
                                            <span class="block text-xs text-slate-500 truncate">{{ $enrollment->user->email }}</span>
                                            <span class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                                                <span>{{ __('On Day :current of :total', ['current' => $enrollment->currentDayNumber(), 'total' => $course->duration_days]) }}</span>
                                                <span>{{ $enrollment->last_answer_at ? __('Last answer :time', ['time' => $lastSeen->diffForHumans()]) : __('Enrolled :time', ['time' => $lastSeen->diffForHumans()]) }}</span>
                                                <span>{{ $remindedAt ? __('Reminded :time', ['time' => \Illuminate\Support\Carbon::parse($remindedAt)->diffForHumans()]) : __('Never reminded') }}</span>
                                            </span>
                                            <x-progress-bar size="sm" class="mt-2" :percent="$enrollment->progressPercent()" />
                                        </span>
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <x-input-error class="px-6 pb-4" :messages="$errors->get('learner_ids') ?: collect($errors->get('learner_ids.*'))->flatten()->unique()->all()" />
                </x-card>

                <x-card class="p-6 space-y-5 lg:col-span-2">
                    <h2 class="font-semibold text-slate-900">{{ __('Email') }}</h2>

                    <div>
                        <x-input-label for="subject" :value="__('Subject')" />
                        <x-text-input id="subject" name="subject" type="text" class="mt-1 block w-full" maxlength="{{ \App\Http\Requests\Admin\SendReminderRequest::MAX_SUBJECT_LENGTH }}"
                                      :value="old('subject', \App\Http\Controllers\Admin\ReminderController::DEFAULT_SUBJECT)" required />
                        <x-input-error class="mt-2" :messages="$errors->get('subject')" />
                    </div>

                    <div>
                        <x-input-label for="body" :value="__('Message')" />
                        <textarea id="body" name="body" rows="9" required maxlength="{{ \App\Http\Requests\Admin\SendReminderRequest::MAX_BODY_LENGTH }}"
                                  class="mt-1 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('body', \App\Http\Controllers\Admin\ReminderController::DEFAULT_BODY) }}</textarea>
                        <x-input-error class="mt-2" :messages="$errors->get('body')" />
                        <p class="mt-2 text-xs text-slate-500">{{ __('Leave a blank line between paragraphs. These words are replaced for each learner:') }}</p>
                        <ul class="mt-2 grid grid-cols-2 gap-1.5 text-xs text-slate-600">
                            <li><code class="rounded bg-slate-100 px-1.5 py-0.5">{name}</code> {{ __('their name') }}</li>
                            <li><code class="rounded bg-slate-100 px-1.5 py-0.5">{course}</code> {{ __('course title') }}</li>
                            <li><code class="rounded bg-slate-100 px-1.5 py-0.5">{day}</code> {{ __('their next day') }}</li>
                            <li><code class="rounded bg-slate-100 px-1.5 py-0.5">{days_inactive}</code> {{ __('days quiet') }}</li>
                        </ul>
                        <p class="mt-3 text-xs text-slate-500">{{ __('Each email ends with a “Continue Day …” button that opens the learner’s next day.') }}</p>
                    </div>

                    <x-primary-button class="w-full justify-center" ::disabled="selected.length === 0">
                        <span x-text="selected.length === 1 ? @js(__('Send to 1 learner')) : @js(__('Send to')) + ' ' + selected.length + ' ' + @js(__('learners'))">{{ __('Send reminder') }}</span>
                    </x-primary-button>
                </x-card>
            </form>
        @endif

        <x-card class="overflow-hidden">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="font-semibold text-slate-900">{{ __('Recent reminders') }}</h2>
            </div>
            @if ($recentReminders->isEmpty())
                <p class="px-6 py-8 text-center text-sm text-slate-500">{{ __('No reminders sent yet.') }}</p>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($recentReminders as $reminder)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 text-sm">
                            <div class="min-w-0">
                                <p class="font-medium text-slate-900 truncate">{{ $reminder->subject }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ $reminder->course?->title }} · {{ $reminder->sender?->name ?? __('Deleted admin') }} · {{ $reminder->created_at->diffForHumans() }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-badge tone="indigo">{{ trans_choice(':count sent|:count sent', $reminder->sent_count, ['count' => $reminder->sent_count]) }}</x-badge>
                                @if ($reminder->failed_count > 0)
                                    <x-badge tone="rose">{{ __(':count failed', ['count' => $reminder->failed_count]) }}</x-badge>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
</x-app-layout>
