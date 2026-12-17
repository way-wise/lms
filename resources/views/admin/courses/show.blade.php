<x-app-layout>
    <x-slot name="title">{{ $course->title }}</x-slot>

    <x-slot name="header">
        <a href="{{ route('admin.courses.index') }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; {{ __('Courses') }}</a>
        <div class="mt-1 flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $course->title }}</h1>
                    <x-badge :tone="$course->is_published ? 'emerald' : 'amber'">{{ $course->is_published ? __('Published') : __('Draft') }}</x-badge>
                </div>
                <p class="mt-1 text-sm text-slate-500">{{ trans_choice(':count day|:count days', $course->duration_days, ['count' => $course->duration_days]) }} · {{ trans_choice(':count learner enrolled|:count learners enrolled', $course->enrollments_count, ['count' => $course->enrollments_count]) }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-link-button variant="secondary" :href="route('courses.show', $course)">{{ __('Preview') }}</x-link-button>
                <x-link-button variant="secondary" :href="route('admin.courses.submissions', $course)">{{ __('Answers') }}</x-link-button>
                <x-link-button :href="route('admin.courses.edit', $course)">{{ __('Edit course') }}</x-link-button>
            </div>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @if ($course->description)
            <p class="mb-6 max-w-3xl text-slate-600">{{ $course->description }}</p>
        @endif

        <x-card class="overflow-hidden">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="font-semibold text-slate-900">{{ __('Daily lessons') }}</h2>
                <p class="text-sm text-slate-500">{{ __('Each day needs resources and a question learners answer to unlock the next day.') }}</p>
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach ($course->days as $day)
                    <li class="flex flex-wrap items-center gap-4 px-6 py-4 hover:bg-slate-50/60">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-sm font-semibold text-indigo-700">{{ $day->day_number }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="font-medium text-slate-900 truncate">{{ $day->title }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                <x-badge :tone="$day->resources_count ? 'indigo' : 'slate'">{{ trans_choice(':count resource|:count resources', $day->resources_count, ['count' => $day->resources_count]) }}</x-badge>
                                @if ($day->hasQuestion())
                                    <x-badge tone="emerald">{{ __('Question set') }}</x-badge>
                                @else
                                    <x-badge tone="amber">{{ __('No question') }}</x-badge>
                                @endif
                                @if ($day->submissions_count)
                                    <a href="{{ route('admin.courses.submissions', [$course, 'day' => $day->day_number]) }}" class="text-slate-500 hover:text-indigo-600">
                                        {{ trans_choice(':count answer|:count answers', $day->submissions_count, ['count' => $day->submissions_count]) }}
                                    </a>
                                @endif
                            </div>
                        </div>
                        <x-link-button variant="soft" :href="route('admin.courses.days.edit', [$course, $day])">{{ __('Edit day') }}</x-link-button>
                    </li>
                @endforeach
            </ul>
        </x-card>
    </div>
</x-app-layout>
