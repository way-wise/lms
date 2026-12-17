<x-app-layout>
    <x-slot name="title">{{ $course->title }}</x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-700">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
            {{ __('Back to dashboard') }}
        </a>

        <section class="rounded-3xl border border-indigo-100 bg-gradient-to-br from-indigo-50 via-white to-sky-50 p-6 sm:p-10">
            <div class="grid gap-8 lg:grid-cols-3 lg:items-center">
                <div class="lg:col-span-2">
                    <x-badge tone="indigo">{{ trans_choice(':count day program|:count days program', $course->duration_days, ['count' => $course->duration_days]) }}</x-badge>
                    <h1 class="mt-3 text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">{{ $course->title }}</h1>
                    @if ($course->description)
                        <p class="mt-3 max-w-2xl text-slate-600">{{ $course->description }}</p>
                    @endif
                </div>

                <div class="rounded-2xl bg-white/90 border border-white shadow-lg shadow-indigo-100/60 p-6">
                    @if ($enrollment)
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-500">{{ __('Your progress') }}</span>
                            <span class="font-semibold text-slate-800">{{ $enrollment->progressPercent() }}%</span>
                        </div>
                        <x-progress-bar class="mt-2" :percent="$enrollment->progressPercent()" />
                        <p class="mt-3 text-sm text-slate-500">{{ __(':done of :total days completed', ['done' => $enrollment->completedDaysCount(), 'total' => $course->duration_days]) }}</p>
                        @if ($currentDayNumber)
                            <x-link-button class="mt-5 w-full" :href="route('courses.days.show', [$course, $currentDayNumber])">
                                {{ __('Continue Day :day', ['day' => $currentDayNumber]) }}
                            </x-link-button>
                        @else
                            <div class="mt-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                                {{ __('🎉 You have completed this course!') }}
                            </div>
                        @endif
                    @elseif (Auth::user()->isAdmin())
                        <p class="text-sm text-slate-600">{{ __("You're viewing this course as an admin.") }}</p>
                        <x-link-button class="mt-4 w-full" :href="route('admin.courses.show', $course)">{{ __('Manage course') }}</x-link-button>
                    @else
                        <p class="text-sm text-slate-600">{{ __('Learn one day at a time. Each day has a short lesson and one question to unlock the next day.') }}</p>
                        <form method="POST" action="{{ route('courses.enroll', $course) }}" class="mt-5">
                            @csrf
                            <x-primary-button class="w-full">{{ __('Enroll & start Day 1') }}</x-primary-button>
                        </form>
                    @endif
                </div>
            </div>
        </section>

        <section>
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-xl font-semibold text-slate-900">{{ __('Course schedule') }}</h2>
                    <p class="text-sm text-slate-500">{{ __('Answer each day\'s question to unlock the next one.') }}</p>
                </div>
                <div class="flex items-center gap-4 text-xs text-slate-500">
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>{{ __('Completed') }}</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-indigo-500"></span>{{ __('Up next') }}</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-slate-300"></span>{{ __('Locked') }}</span>
                </div>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($course->days as $day)
                    @php
                        $isDone = $completedDayNumbers->has($day->day_number);
                        $isCurrent = $day->day_number === $currentDayNumber;
                        $isOpen = Auth::user()->isAdmin() || ($enrollment && ($isDone || $isCurrent));
                    @endphp

                    @if ($isOpen)
                        <a href="{{ route('courses.days.show', [$course, $day]) }}"
                           class="group flex flex-col rounded-2xl border p-4 transition hover:-translate-y-0.5 hover:shadow-md
                                  {{ $isCurrent ? 'border-indigo-300 bg-indigo-50 ring-2 ring-indigo-200' : ($isDone ? 'border-emerald-200 bg-white' : 'border-slate-200 bg-white') }}">
                    @else
                        <div class="flex flex-col rounded-2xl border border-slate-200 bg-slate-50/80 p-4 opacity-70">
                    @endif
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider {{ $isCurrent ? 'text-indigo-600' : ($isDone ? 'text-emerald-600' : 'text-slate-400') }}">{{ __('Day :day', ['day' => $day->day_number]) }}</span>
                                @if ($isDone)
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-500 text-white">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" /></svg>
                                    </span>
                                @elseif ($isCurrent)
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-indigo-600 text-white">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor"><path d="M6.3 2.84A1.5 1.5 0 0 0 4 4.11v11.78a1.5 1.5 0 0 0 2.3 1.27l9.344-5.891a1.5 1.5 0 0 0 0-2.538L6.3 2.841Z" /></svg>
                                    </span>
                                @elseif (! $isOpen)
                                    <svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd" /></svg>
                                @endif
                            </div>
                            <p class="mt-3 text-sm font-medium leading-snug {{ $isOpen ? 'text-slate-800' : 'text-slate-500' }} line-clamp-2">{{ $day->title }}</p>
                    @if ($isOpen)
                        </a>
                    @else
                        </div>
                    @endif
                @endforeach
            </div>
        </section>
    </div>
</x-app-layout>
