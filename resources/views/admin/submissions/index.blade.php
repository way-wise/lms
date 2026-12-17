<x-app-layout>
    <x-slot name="title">{{ __('Answers') }} · {{ $course->title }}</x-slot>

    <x-slot name="header">
        <a href="{{ route('admin.courses.show', $course) }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; {{ $course->title }}</a>
        <div class="mt-1 flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('Learner answers') }}</h1>
            <form method="GET" action="{{ route('admin.courses.submissions', $course) }}" class="flex items-center gap-2">
                <label for="day" class="text-sm text-slate-500">{{ __('Show') }}</label>
                <select id="day" name="day" onchange="this.form.submit()" class="rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">{{ __('All days') }}</option>
                    @foreach ($course->days as $day)
                        <option value="{{ $day->day_number }}" @selected($dayNumber === $day->day_number)>{{ __('Day :day', ['day' => $day->day_number]) }} · {{ \Illuminate\Support\Str::limit($day->title, 40) }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-4">
        @forelse ($submissions as $submission)
            <x-card class="p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-100 text-sm font-semibold text-indigo-700">
                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($submission->enrollment->user->name, 0, 1)) }}
                        </span>
                        <div>
                            <a href="{{ route('admin.learners.show', $submission->enrollment->user) }}" class="font-medium text-slate-900 hover:text-indigo-600">{{ $submission->enrollment->user->name }}</a>
                            <p class="text-xs text-slate-500">{{ $submission->enrollment->user->email }}</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <x-badge tone="indigo">{{ __('Day :day', ['day' => $submission->courseDay->day_number]) }}</x-badge>
                        <p class="mt-1 text-xs text-slate-400">{{ $submission->created_at->format('M j, Y · g:i A') }}</p>
                    </div>
                </div>
                @if ($submission->courseDay->question)
                    <p class="mt-4 text-sm font-medium text-slate-500">{{ $submission->courseDay->question }}</p>
                @endif
                <p class="mt-2 whitespace-pre-line text-slate-700">{{ $submission->answer ?: __('Marked as complete.') }}</p>
            </x-card>
        @empty
            <x-card class="border-dashed p-10 text-center text-sm text-slate-500">
                {{ __('No answers yet.') }}
            </x-card>
        @endforelse

        <div>{{ $submissions->links() }}</div>
    </div>
</x-app-layout>
