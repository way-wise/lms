<x-app-layout>
    <x-slot name="title">{{ __('Admin') }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-indigo-600">{{ __('Admin') }}</p>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('Welcome back, :name', ['name' => Auth::user()->name]) }}</h1>
            </div>
            <x-link-button :href="route('admin.courses.create')">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                {{ __('New course') }}
            </x-link-button>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card :label="__('Courses')" :value="$stats['courses']" tone="indigo">
                <x-slot name="icon"><x-application-logo class="h-6 w-6" /></x-slot>
            </x-stat-card>
            <x-stat-card :label="__('Published')" :value="$stats['publishedCourses']" tone="emerald">
                <x-slot name="icon"><svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg></x-slot>
            </x-stat-card>
            <a href="{{ route('admin.learners.index') }}" class="block rounded-2xl transition hover:-translate-y-0.5 hover:shadow-md">
            <x-stat-card :label="__('Learners')" :value="$stats['learners']" tone="sky">
                <x-slot name="icon"><svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" /></svg></x-slot>
            </x-stat-card>
            </a>
            <x-stat-card :label="__('Answers submitted')" :value="$stats['submissions']" tone="amber">
                <x-slot name="icon"><svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" /></svg></x-slot>
            </x-stat-card>
        </section>

        <div class="grid gap-8 lg:grid-cols-5">
            <x-card class="lg:col-span-3 overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h2 class="font-semibold text-slate-900">{{ __('Courses') }}</h2>
                    <a href="{{ route('admin.courses.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">{{ __('View all') }}</a>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($courses as $course)
                        <li class="flex items-center justify-between gap-4 px-6 py-4">
                            <div class="min-w-0">
                                <a href="{{ route('admin.courses.show', $course) }}" class="font-medium text-slate-900 hover:text-indigo-600 truncate block">{{ $course->title }}</a>
                                <p class="text-xs text-slate-500">{{ trans_choice(':count day|:count days', $course->days_count, ['count' => $course->days_count]) }} · {{ trans_choice(':count learner|:count learners', $course->enrollments_count, ['count' => $course->enrollments_count]) }}</p>
                            </div>
                            <x-badge :tone="$course->is_published ? 'emerald' : 'amber'">{{ $course->is_published ? __('Published') : __('Draft') }}</x-badge>
                        </li>
                    @empty
                        <li class="px-6 py-10 text-center text-sm text-slate-500">{{ __('No courses yet.') }}</li>
                    @endforelse
                </ul>
            </x-card>

            <x-card class="lg:col-span-2 overflow-hidden">
                <div class="border-b border-slate-100 px-6 py-4">
                    <h2 class="font-semibold text-slate-900">{{ __('Recent answers') }}</h2>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($recentSubmissions as $submission)
                        <li class="px-6 py-4">
                            <div class="flex items-center justify-between gap-2">
                                <a href="{{ route('admin.learners.show', $submission->enrollment->user) }}" class="text-sm font-medium text-slate-800 hover:text-indigo-600 truncate">{{ $submission->enrollment->user->name }}</a>
                                <span class="text-xs text-slate-400 shrink-0">{{ $submission->created_at->diffForHumans() }}</span>
                            </div>
                            <a href="{{ route('admin.courses.submissions', [$submission->courseDay->course, 'day' => $submission->courseDay->day_number]) }}" class="text-xs text-indigo-600 hover:text-indigo-500">
                                {{ __('Day :day', ['day' => $submission->courseDay->day_number]) }} · {{ $submission->courseDay->course->title }}
                            </a>
                            <p class="mt-1 text-sm text-slate-500 line-clamp-2">{{ $submission->answer }}</p>
                        </li>
                    @empty
                        <li class="px-6 py-10 text-center text-sm text-slate-500">{{ __('No answers submitted yet.') }}</li>
                    @endforelse
                </ul>
            </x-card>
        </div>
    </div>
</x-app-layout>
