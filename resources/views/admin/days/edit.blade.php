@php
    $dayFormFailed = $errors->getBag('default')->any();
    $previousDay = $day->day_number > 1 ? $day->day_number - 1 : null;
    $nextDay = $day->day_number < $course->duration_days ? $day->day_number + 1 : null;
@endphp

<x-app-layout>
    <x-slot name="title">{{ __('Day :day', ['day' => $day->day_number]) }} · {{ $course->title }}</x-slot>

    <x-slot name="header">
        <a href="{{ route('admin.courses.show', $course) }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; {{ $course->title }}</a>
        <div class="mt-1 flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('Day :day', ['day' => $day->day_number]) }} <span class="text-slate-400 font-normal">/ {{ $course->duration_days }}</span></h1>
            <div class="flex flex-wrap gap-2">
                @if ($previousDay)
                    <x-link-button variant="secondary" :href="route('admin.courses.days.edit', [$course, $previousDay])">&larr; {{ __('Day :day', ['day' => $previousDay]) }}</x-link-button>
                @endif
                <x-link-button variant="secondary" :href="route('courses.days.show', [$course, $day])">{{ __('Preview') }}</x-link-button>
                @if ($nextDay)
                    <x-link-button variant="secondary" :href="route('admin.courses.days.edit', [$course, $nextDay])">{{ __('Day :day', ['day' => $nextDay]) }} &rarr;</x-link-button>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 grid gap-8 lg:grid-cols-5">
        <div class="lg:col-span-2 space-y-8">
            <x-card class="p-6">
                <h2 class="font-semibold text-slate-900">{{ __('Day details') }}</h2>
                <form method="POST" action="{{ route('admin.courses.days.update', [$course, $day]) }}" class="mt-5 space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="day_title" :value="__('Title')" />
                        <x-text-input id="day_title" name="title" type="text" class="mt-1 block w-full" :value="$dayFormFailed ? old('title', $day->title) : $day->title" required />
                        <x-input-error class="mt-2" :messages="$errors->get('title')" />
                    </div>

                    <div>
                        <x-input-label for="question" :value="__('Question for learners')" />
                        <textarea id="question" name="question" rows="5" class="mt-1 block w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                  placeholder="{{ __('e.g. Explain AaaS in your own words.') }}">{{ $dayFormFailed ? old('question', $day->question) : $day->question }}</textarea>
                        <p class="mt-1 text-xs text-slate-500">{{ __('Learners must answer this to unlock the next day.') }}</p>
                        <x-input-error class="mt-2" :messages="$errors->get('question')" />
                    </div>

                    <div class="flex justify-end">
                        <x-primary-button>{{ __('Save day') }}</x-primary-button>
                    </div>
                </form>
            </x-card>
        </div>

        <div class="lg:col-span-3 space-y-8">
            <x-card class="overflow-hidden">
                <div class="border-b border-slate-100 px-6 py-4">
                    <h2 class="font-semibold text-slate-900">{{ __('Resources') }}</h2>
                    <p class="text-sm text-slate-500">{{ __('Shown to learners in this order.') }}</p>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($day->resources as $resource)
                        <li class="flex items-center gap-4 px-6 py-4">
                            <x-resource-icon :type="$resource->type" />
                            <div class="min-w-0 flex-1">
                                <p class="font-medium text-slate-900 truncate">{{ $resource->title }}</p>
                                <p class="text-xs text-slate-500 truncate">
                                    {{ $resource->type->label() }}
                                    @if ($resource->url) · {{ $resource->url }} @endif
                                    @if ($resource->file_name) · {{ $resource->file_name }} @endif
                                </p>
                            </div>
                            <a href="{{ route('admin.resources.edit', $resource) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">{{ __('Edit') }}</a>
                            <form method="POST" action="{{ route('admin.resources.destroy', $resource) }}" onsubmit="return confirm(@js(__('Remove this resource?')))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm font-medium text-rose-600 hover:text-rose-500">{{ __('Remove') }}</button>
                            </form>
                        </li>
                    @empty
                        <li class="px-6 py-10 text-center text-sm text-slate-500">{{ __('No resources yet. Add the first one below.') }}</li>
                    @endforelse
                </ul>
            </x-card>

            <x-card class="p-6">
                <h2 class="font-semibold text-slate-900">{{ __('Add a resource') }}</h2>
                <p class="text-sm text-slate-500">{{ __('Rich text, a PDF, a YouTube video or an external link.') }}</p>
                <form method="POST" action="{{ route('admin.resources.store', $day) }}" enctype="multipart/form-data" class="mt-5">
                    @csrf
                    @include('admin.resources._fields', ['resource' => new \App\Models\DayResource])

                    <div class="mt-6 flex justify-end">
                        <x-primary-button>{{ __('Add resource') }}</x-primary-button>
                    </div>
                </form>
            </x-card>
        </div>
    </div>
</x-app-layout>
