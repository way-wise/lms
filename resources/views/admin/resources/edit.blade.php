<x-app-layout>
    <x-slot name="title">{{ __('Edit resource') }}</x-slot>

    <x-slot name="header">
        <a href="{{ route('admin.courses.days.edit', [$course, $day]) }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; {{ __('Day :day', ['day' => $day->day_number]) }} · {{ $day->title }}</a>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ __('Edit resource') }}</h1>
    </x-slot>

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <x-card class="p-6 sm:p-8">
            <form method="POST" action="{{ route('admin.resources.update', $resource) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('admin.resources._fields')

                <div class="mt-8 flex items-center justify-end gap-3">
                    <x-link-button variant="secondary" :href="route('admin.courses.days.edit', [$course, $day])">{{ __('Cancel') }}</x-link-button>
                    <x-primary-button>{{ __('Save resource') }}</x-primary-button>
                </div>
            </form>
        </x-card>
    </div>
</x-app-layout>
