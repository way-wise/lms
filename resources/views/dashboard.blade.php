@php
    $hour = now()->hour;
    $greeting = $hour < 12 ? __('Good morning') : ($hour < 18 ? __('Good afternoon') : __('Good evening'));
@endphp

<x-app-layout>
    <x-slot name="title">{{ __('My Learning') }}</x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-10">
        {{-- Hero --}}
        <section class="relative overflow-hidden rounded-3xl border border-indigo-100 bg-gradient-to-br from-indigo-50 via-white to-sky-50 p-6 sm:p-10">
            <div class="absolute -right-16 -top-16 h-56 w-56 rounded-full bg-sky-100/70 blur-2xl"></div>
            <div class="absolute -bottom-20 right-40 h-48 w-48 rounded-full bg-indigo-100/70 blur-2xl"></div>

            <div class="relative grid gap-8 lg:grid-cols-5 lg:items-center">
                <div class="lg:col-span-3">
                    <p class="text-sm font-medium text-indigo-600">{{ $greeting }},</p>
                    <h1 class="mt-1 text-3xl sm:text-4xl font-bold tracking-tight text-slate-900">{{ Auth::user()->name }}</h1>
                    <p class="mt-3 max-w-xl text-slate-600">
                        @if ($continueEnrollment)
                            {{ __('One lesson a day keeps you moving. Pick up right where you left off.') }}
                        @else
                            {{ __('Ready to learn something new? Choose a course below and start with Day 1.') }}
                        @endif
                    </p>
                </div>

                @if ($continueEnrollment)
                    @php($currentDay = $continueEnrollment->currentDayNumber())
                    <div class="lg:col-span-2">
                        <div class="rounded-2xl bg-white/90 backdrop-blur border border-white shadow-lg shadow-indigo-100/60 p-6">
                            <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">{{ __('Continue learning') }}</p>
                            <h2 class="mt-2 text-lg font-semibold text-slate-900 leading-snug">{{ $continueEnrollment->course->title }}</h2>
                            <div class="mt-4 flex items-center justify-between text-sm text-slate-500">
                                <span>{{ __('Day :current of :total', ['current' => $currentDay, 'total' => $continueEnrollment->course->duration_days]) }}</span>
                                <span class="font-medium text-slate-700">{{ $continueEnrollment->progressPercent() }}%</span>
                            </div>
                            <x-progress-bar class="mt-2" :percent="$continueEnrollment->progressPercent()" />
                            <x-link-button class="mt-5 w-full" :href="route('courses.days.show', [$continueEnrollment->course, $currentDay])">
                                {{ __('Continue Day :day', ['day' => $currentDay]) }}
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                            </x-link-button>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        {{-- Stats --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-stat-card :label="__('Active courses')" :value="$stats['active']" tone="indigo">
                <x-slot name="icon">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" /></svg>
                </x-slot>
            </x-stat-card>
            <x-stat-card :label="__('Days completed')" :value="$stats['daysCompleted']" tone="sky">
                <x-slot name="icon">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5m-9-6h.008v.008H12v-.008ZM12 15h.008v.008H12V15Zm0 2.25h.008v.008H12v-.008ZM9.75 15h.008v.008H9.75V15Zm0 2.25h.008v.008H9.75v-.008ZM7.5 15h.008v.008H7.5V15Zm0 2.25h.008v.008H7.5v-.008Zm6.75-4.5h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V15Zm0 2.25h.008v.008h-.008v-.008Zm2.25-4.5h.008v.008H16.5v-.008Zm0 2.25h.008v.008H16.5V15Z" /></svg>
                </x-slot>
            </x-stat-card>
            <x-stat-card :label="__('Courses completed')" :value="$stats['coursesCompleted']" tone="emerald">
                <x-slot name="icon">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 0 0 7.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 0 0 2.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 0 1 2.916.52 6.003 6.003 0 0 1-5.395 4.972m0 0a6.726 6.726 0 0 1-2.749 1.35m0 0a6.772 6.772 0 0 1-3.044 0" /></svg>
                </x-slot>
            </x-stat-card>
        </section>

        {{-- My courses --}}
        <section>
            <div class="flex items-end justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-slate-900">{{ __('My courses') }}</h2>
                    <p class="text-sm text-slate-500">{{ __('Your enrolled programs and progress.') }}</p>
                </div>
            </div>

            @if ($enrollments->isEmpty())
                <x-card class="mt-4 border-dashed p-10 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                        <x-application-logo class="h-6 w-6" />
                    </div>
                    <p class="mt-4 font-medium text-slate-800">{{ __("You haven't enrolled in any courses yet.") }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ __('Browse the courses below to get started.') }}</p>
                </x-card>
            @else
                <div class="mt-4 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($enrollments as $enrollment)
                        @php($currentDay = $enrollment->currentDayNumber())
                        <x-card class="flex flex-col p-6 transition hover:-translate-y-0.5 hover:shadow-md">
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="font-semibold text-slate-900 leading-snug">{{ $enrollment->course->title }}</h3>
                                @if ($enrollment->isCompleted())
                                    <x-badge tone="emerald">{{ __('Completed') }}</x-badge>
                                @else
                                    <x-badge tone="indigo">{{ __('In progress') }}</x-badge>
                                @endif
                            </div>
                            <div class="mt-5 flex items-center justify-between text-sm">
                                <span class="text-slate-500">{{ __(':done of :total days', ['done' => $enrollment->completedDaysCount(), 'total' => $enrollment->course->duration_days]) }}</span>
                                <span class="font-medium text-slate-700">{{ $enrollment->progressPercent() }}%</span>
                            </div>
                            <x-progress-bar class="mt-2" :percent="$enrollment->progressPercent()" />
                            <div class="mt-6 flex items-center gap-2 pt-1 mt-auto">
                                @if ($currentDay)
                                    <x-link-button class="flex-1" :href="route('courses.days.show', [$enrollment->course, $currentDay])">
                                        {{ __('Go to Day :day', ['day' => $currentDay]) }}
                                    </x-link-button>
                                @endif
                                <x-link-button variant="secondary" class="{{ $currentDay ? '' : 'flex-1' }}" :href="route('courses.show', $enrollment->course)">
                                    {{ __('Overview') }}
                                </x-link-button>
                            </div>
                        </x-card>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Explore --}}
        @if ($availableCourses->isNotEmpty())
            <section>
                <h2 class="text-xl font-semibold text-slate-900">{{ __('Explore courses') }}</h2>
                <p class="text-sm text-slate-500">{{ __('Programs you can join today.') }}</p>

                <div class="mt-4 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($availableCourses as $course)
                        <x-card class="flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-md">
                            <div class="h-24 bg-gradient-to-br from-indigo-500 via-indigo-400 to-sky-400 p-5">
                                <x-badge class="bg-white/90 text-indigo-700">{{ trans_choice(':count day program|:count days program', $course->duration_days, ['count' => $course->duration_days]) }}</x-badge>
                            </div>
                            <div class="flex flex-1 flex-col p-6">
                                <h3 class="font-semibold text-slate-900 leading-snug">{{ $course->title }}</h3>
                                @if ($course->description)
                                    <p class="mt-2 text-sm text-slate-500 line-clamp-3">{{ $course->description }}</p>
                                @endif
                                <div class="mt-auto pt-6 flex gap-2">
                                    <form method="POST" action="{{ route('courses.enroll', $course) }}" class="flex-1">
                                        @csrf
                                        <x-primary-button class="w-full">{{ __('Enroll & start') }}</x-primary-button>
                                    </form>
                                    <x-link-button variant="secondary" :href="route('courses.show', $course)">{{ __('Details') }}</x-link-button>
                                </div>
                            </div>
                        </x-card>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
