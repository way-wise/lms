<x-app-layout>
    <x-slot name="title">{{ __('Learners') }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('Learners') }}</h1>
                <p class="text-sm text-slate-500">{{ trans_choice(':count learner|:count learners', $totalLearners, ['count' => $totalLearners]) }}</p>
            </div>
            <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                <form method="GET" action="{{ route('admin.learners.index') }}" class="flex flex-1 items-center gap-2">
                    <x-text-input name="search" type="search" class="w-full sm:w-64 text-sm" :value="$search" placeholder="{{ __('Search name or email…') }}" />
                    <x-secondary-button type="submit">{{ __('Search') }}</x-secondary-button>
                </form>
                <x-link-button variant="secondary" :href="route('admin.reminders.create')">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" /></svg>
                    {{ __('Remind lagging') }}
                </x-link-button>
                <x-link-button :href="route('admin.learners.create')">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                    {{ __('Add learner') }}
                </x-link-button>
            </div>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-center gap-4 text-xs text-slate-500">
            <span class="flex items-center gap-1.5"><x-badge tone="indigo">{{ __('Active') }}</x-badge> {{ __('answered in the last 3 days') }}</span>
            <span class="flex items-center gap-1.5"><x-badge tone="amber">{{ __('Inactive') }}</x-badge> {{ __('no answer for 3+ days') }}</span>
            <span class="flex items-center gap-1.5"><x-badge tone="slate">{{ __('Not started') }}</x-badge> {{ __('no answers yet') }}</span>
            <span class="flex items-center gap-1.5"><x-badge tone="rose">{{ __('Invitation pending') }}</x-badge> {{ __("hasn't set a password yet") }}</span>
        </div>

        <x-card class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-3">{{ __('Learner') }}</th>
                            <th class="px-6 py-3 min-w-[18rem]">{{ __('Progress') }}</th>
                            <th class="px-6 py-3">{{ __('Status') }}</th>
                            <th class="px-6 py-3">{{ __('Answers') }}</th>
                            <th class="px-6 py-3">{{ __('Last active') }}</th>
                            <th class="px-6 py-3">{{ __('Joined') }}</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($learners as $learner)
                            @php
                                $enrollments = $learner->enrollments->filter(fn ($enrollment) => $enrollment->course->is_published);
                                $allCompleted = $enrollments->isNotEmpty() && $enrollments->every->isCompleted();
                            @endphp
                            <tr class="align-top hover:bg-slate-50/60">
                                <td class="px-6 py-4">
                                    <a href="{{ route('admin.learners.show', $learner) }}" class="flex items-center gap-3 group">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-sm font-semibold text-indigo-700">
                                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($learner->name, 0, 1)) }}
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block font-medium text-slate-900 group-hover:text-indigo-600 truncate">{{ $learner->name }}</span>
                                            <span class="block text-xs text-slate-500 truncate">{{ $learner->email }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td class="px-6 py-4 space-y-3">
                                    @forelse ($enrollments as $enrollment)
                                        @php($currentDay = $enrollment->currentDayNumber())
                                        <div>
                                            <div class="flex items-center justify-between gap-3 text-xs">
                                                <span class="text-slate-600 truncate max-w-[14rem]" title="{{ $enrollment->course->title }}">{{ $enrollment->course->title }}</span>
                                                <span class="shrink-0 font-medium text-slate-700">
                                                    {{ $currentDay ? __('Day :current/:total', ['current' => $currentDay, 'total' => $enrollment->course->duration_days]) : __('Done') }}
                                                </span>
                                            </div>
                                            <x-progress-bar size="sm" class="mt-1.5" :percent="$enrollment->progressPercent()" />
                                        </div>
                                    @empty
                                        <span class="text-xs text-slate-400">{{ __("Hasn't opened a course yet") }}</span>
                                    @endforelse
                                </td>
                                <td class="px-6 py-4"><x-learner-status :last-activity-at="$learner->last_activity_at" :completed="$allCompleted" :pending="$learner->hasPendingInvitation()" /></td>
                                <td class="px-6 py-4 text-slate-600">{{ $learner->day_submissions_count }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-slate-600">
                                    {{ $learner->last_activity_at ? \Illuminate\Support\Carbon::parse($learner->last_activity_at)->diffForHumans() : '—' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-slate-500">{{ $learner->created_at->format('M j, Y') }}</td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.learners.show', $learner) }}" class="font-medium text-indigo-600 hover:text-indigo-500">{{ __('View') }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-500">
                                    {{ $search !== '' ? __('No learners match “:search”.', ['search' => $search]) : __('No learners yet. Use “Add learner” to invite someone.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <div>{{ $learners->links() }}</div>
    </div>
</x-app-layout>
