@php
    $totalDays = $course->duration_days;
    $isLastDay = $day->day_number >= $totalDays;
    $nextDayNumber = $isLastDay ? null : $day->day_number + 1;
    $previousDayNumber = $day->day_number > 1 ? $day->day_number - 1 : null;
    $canOpen = fn (int $number): bool => $isPreview || Auth::user()->isAdmin()
        || $completedDayNumbers->has($number) || $number === $currentDayNumber;
@endphp

<x-app-layout>
    <x-slot name="title">{{ __('Day :day', ['day' => $day->day_number]) }} · {{ $day->title }}</x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <nav class="flex flex-wrap items-center gap-1 text-sm text-slate-500">
            <a href="{{ route('dashboard') }}" class="hover:text-slate-700">{{ __('My Learning') }}</a>
            <svg class="h-4 w-4 text-slate-300" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" /></svg>
            <a href="{{ route('courses.show', $course) }}" class="hover:text-slate-700 truncate max-w-[16rem]">{{ $course->title }}</a>
            <svg class="h-4 w-4 text-slate-300" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" /></svg>
            <span class="text-slate-700">{{ __('Day :day', ['day' => $day->day_number]) }}</span>
        </nav>

        @if ($isPreview)
            <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 flex flex-wrap items-center justify-between gap-3">
                <span>{{ __('Admin preview — this is what learners see. Only learners can submit answers.') }}</span>
                <a href="{{ route('admin.courses.days.edit', [$course, $day]) }}" class="font-semibold underline">{{ __('Edit this day') }}</a>
            </div>
        @endif

        <div class="mt-6 grid grid-cols-1 gap-8 lg:grid-cols-12">
            {{-- Lesson --}}
            <div class="min-w-0 lg:col-span-8 space-y-6">
                <header>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge tone="indigo">{{ __('Day :day of :total', ['day' => $day->day_number, 'total' => $totalDays]) }}</x-badge>
                        @if ($submission)
                            <x-badge tone="emerald">{{ __('Completed') }}</x-badge>
                        @endif
                    </div>
                    <h1 class="mt-3 text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">{{ $day->title }}</h1>
                </header>

                @forelse ($day->resources as $resource)
                    @php
                        $canListen = in_array($resource->type, [\App\ResourceType::RichText, \App\ResourceType::Pdf], true);
                    @endphp
                    <x-card class="overflow-clip" x-data="{{ $canListen ? 'readAloud' : '' }}">
                        <div class="flex items-center gap-3 border-b border-slate-100 px-6 py-4">
                            <x-resource-icon :type="$resource->type" />
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">{{ $resource->type->label() }}</p>
                                <h2 class="font-semibold text-slate-900 truncate">{{ $resource->title }}</h2>
                            </div>
                            @if ($canListen)
                                <x-read-aloud-button />
                            @endif
                        </div>

                        @if ($canListen)
                            <x-read-aloud-player />
                        @endif

                        @switch($resource->type)
                            @case(\App\ResourceType::RichText)
                                <div class="rich-text px-6 py-6" x-ref="content">{!! $resource->body !!}</div>
                                @break

                            @case(\App\ResourceType::Youtube)
                                <div class="p-4 sm:p-6">
                                    <div class="aspect-video overflow-hidden rounded-xl bg-slate-900">
                                        <iframe class="h-full w-full" src="{{ $resource->youtubeEmbedUrl() }}" title="{{ $resource->title }}"
                                                loading="lazy" referrerpolicy="strict-origin-when-cross-origin"
                                                allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                                    </div>
                                </div>
                                @break

                            @case(\App\ResourceType::Pdf)
                                <div class="p-4 sm:p-6 space-y-4">
                                    <div x-ref="content">
                                        <div data-pdf-viewer x-data="pdfViewer(@js(route('resources.file', $resource)))">
                                            <div x-ref="scroller" data-read-scroller class="h-[70vh] overflow-y-auto overscroll-contain rounded-xl border border-slate-200 bg-slate-100 p-3 sm:p-4"
                                                 role="document" aria-label="{{ $resource->title }}">
                                                <div x-ref="pages"></div>
                                                <div x-show="status === 'loading'" data-read-skip class="flex h-full items-center justify-center gap-2 text-sm text-slate-500">
                                                    <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" /><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z" /></svg>
                                                    {{ __('Loading PDF…') }}
                                                </div>
                                                <div x-show="status === 'error'" x-cloak data-read-skip class="flex h-full items-center justify-center px-6 text-center text-sm text-slate-500">
                                                    {{ __('This PDF could not be shown here. Use “Open PDF” to view it.') }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3">
                                        <span class="text-sm text-slate-600 truncate">{{ $resource->file_name }}</span>
                                        <x-link-button variant="soft" :href="route('resources.file', $resource)" target="_blank" rel="noopener">{{ __('Open PDF') }}</x-link-button>
                                    </div>
                                </div>
                                @break

                            @case(\App\ResourceType::Link)
                                <div class="flex flex-wrap items-center justify-between gap-4 px-6 py-5">
                                    <span class="text-sm text-slate-500 truncate">{{ parse_url($resource->url, PHP_URL_HOST) }}</span>
                                    <x-link-button variant="soft" :href="$resource->url" target="_blank" rel="noopener noreferrer">
                                        {{ __('Open link') }}
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" /></svg>
                                    </x-link-button>
                                </div>
                                @break
                        @endswitch
                    </x-card>
                @empty
                    <x-card class="border-dashed p-8 text-center text-sm text-slate-500">
                        {{ __('No resources have been added to this day yet.') }}
                    </x-card>
                @endforelse

                {{-- Question --}}
                <section id="question" class="rounded-2xl border-2 {{ $submission ? 'border-emerald-200 bg-emerald-50/40' : 'border-indigo-200 bg-white' }} p-6 sm:p-8 shadow-sm">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $submission ? 'bg-emerald-100 text-emerald-700' : 'bg-indigo-100 text-indigo-700' }}">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" /></svg>
                        </span>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider {{ $submission ? 'text-emerald-600' : 'text-indigo-600' }}">{{ __("Today's question") }}</p>
                            <p class="text-sm text-slate-500">{{ $isLastDay ? __('Answer to complete the course.') : __('Answer to unlock Day :day.', ['day' => $nextDayNumber]) }}</p>
                        </div>
                    </div>

                    <p class="mt-5 text-lg font-medium text-slate-900 leading-relaxed">
                        {{ $day->question ?: __('No question today — mark this day as complete when you have finished the resources.') }}
                    </p>

                    @if ($submission)
                        <div class="mt-5 rounded-xl border border-emerald-200 bg-white p-4">
                            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">{{ __('Your answer') }} · {{ $submission->created_at->format('M j, Y') }}</p>
                            <p class="mt-2 whitespace-pre-line text-slate-700">{{ $submission->answer ?: __('Marked as complete.') }}</p>
                        </div>

                        <div class="mt-6 flex flex-wrap items-center gap-3">
                            @if ($nextDayNumber)
                                <x-link-button :href="route('courses.days.show', [$course, $nextDayNumber])">
                                    {{ __('Continue to Day :day', ['day' => $nextDayNumber]) }}
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                                </x-link-button>
                            @else
                                <x-link-button :href="route('courses.show', $course)">{{ __('View course summary') }}</x-link-button>
                            @endif
                        </div>
                    @elseif ($enrollment)
                        <form method="POST" action="{{ route('courses.days.submit', [$course, $day]) }}" class="mt-5" x-data="{ answer: @js(old('answer', '')) }">
                            @csrf
                            @if ($day->hasQuestion())
                                <label for="answer" class="sr-only">{{ __('Your answer') }}</label>
                                <textarea id="answer" name="answer" rows="7" x-model="answer" required minlength="{{ \App\Http\Requests\StoreDaySubmissionRequest::MIN_ANSWER_LENGTH }}"
                                          class="w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                          placeholder="{{ __('Write your answer in your own words…') }}"></textarea>
                                <div class="mt-1 flex justify-between text-xs text-slate-400">
                                    <x-input-error :messages="$errors->get('answer')" />
                                    <span x-text="answer.length + ' {{ __('characters') }}'"></span>
                                </div>
                            @endif
                            <div class="mt-4 flex flex-wrap items-center gap-3">
                                <x-primary-button>
                                    @if ($isLastDay)
                                        {{ $day->hasQuestion() ? __('Submit & complete course') : __('Complete course') }}
                                    @else
                                        {{ $day->hasQuestion() ? __('Submit & unlock Day :day', ['day' => $nextDayNumber]) : __('Mark complete & unlock Day :day', ['day' => $nextDayNumber]) }}
                                    @endif
                                </x-primary-button>
                                <span class="text-xs text-slate-400">{{ __('You can\'t change your answer after submitting.') }}</span>
                            </div>
                        </form>
                    @endif
                </section>

                <div class="flex items-center justify-between">
                    @if ($previousDayNumber)
                        <x-link-button variant="secondary" :href="route('courses.days.show', [$course, $previousDayNumber])">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
                            {{ __('Day :day', ['day' => $previousDayNumber]) }}
                        </x-link-button>
                    @else
                        <span></span>
                    @endif
                    @if ($nextDayNumber && $canOpen($nextDayNumber))
                        <x-link-button variant="secondary" :href="route('courses.days.show', [$course, $nextDayNumber])">
                            {{ __('Day :day', ['day' => $nextDayNumber]) }}
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                        </x-link-button>
                    @endif
                </div>
            </div>

            {{-- Sidebar --}}
            <aside class="min-w-0 lg:col-span-4">
                <div class="lg:sticky lg:top-24 space-y-4">
                    @if ($enrollment)
                        <x-card class="p-5">
                            <div class="flex items-center justify-between text-sm">
                                <span class="font-medium text-slate-700">{{ __('Course progress') }}</span>
                                <span class="font-semibold text-slate-900">{{ $enrollment->progressPercent() }}%</span>
                            </div>
                            <x-progress-bar class="mt-2" :percent="$enrollment->progressPercent()" />
                            <p class="mt-2 text-xs text-slate-500">{{ __(':done of :total days completed', ['done' => $enrollment->completedDaysCount(), 'total' => $totalDays]) }}</p>
                        </x-card>
                    @endif

                    <x-card class="overflow-hidden">
                        <p class="border-b border-slate-100 px-5 py-3 text-sm font-semibold text-slate-800">{{ __('All days') }}</p>
                        <ol class="max-h-[60vh] overflow-y-auto p-2">
                            @foreach ($course->days as $listDay)
                                @php
                                    $listDone = $completedDayNumbers->has($listDay->day_number);
                                    $listOpen = $canOpen($listDay->day_number);
                                    $listActive = $listDay->id === $day->id;
                                @endphp
                                <li>
                                    @if ($listOpen)
                                        <a href="{{ route('courses.days.show', [$course, $listDay]) }}"
                                           class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm {{ $listActive ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                                    @else
                                        <div class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm text-slate-400">
                                    @endif
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold
                                            {{ $listDone ? 'bg-emerald-500 text-white' : ($listActive ? 'bg-indigo-600 text-white' : ($listOpen ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-400')) }}">
                                            @if ($listDone)
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" /></svg>
                                            @else
                                                {{ $listDay->day_number }}
                                            @endif
                                        </span>
                                        <span class="truncate">{{ $listDay->title }}</span>
                                        @unless ($listOpen)
                                            <svg class="ml-auto h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd" /></svg>
                                        @endunless
                                    @if ($listOpen)
                                        </a>
                                    @else
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </x-card>
                </div>
            </aside>
        </div>
    </div>
</x-app-layout>
