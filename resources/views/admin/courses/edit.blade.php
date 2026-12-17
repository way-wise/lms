<x-app-layout>
    <x-slot name="title">{{ __('Edit course') }}</x-slot>

    <x-slot name="header">
        <a href="{{ route('admin.courses.show', $course) }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; {{ $course->title }}</a>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ __('Edit course') }}</h1>
    </x-slot>

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <x-card class="p-6 sm:p-8">
            <form method="POST" action="{{ route('admin.courses.update', $course) }}">
                @csrf
                @method('PUT')
                @include('admin.courses._form')

                <div class="mt-8 flex items-center justify-end gap-3">
                    <x-link-button variant="secondary" :href="route('admin.courses.show', $course)">{{ __('Cancel') }}</x-link-button>
                    <x-primary-button>{{ __('Save changes') }}</x-primary-button>
                </div>
            </form>
        </x-card>

        <x-card class="border-rose-200 p-6 sm:p-8">
            <h2 class="font-semibold text-slate-900">{{ __('Delete course') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('This permanently deletes the course, all its days, resources and learner answers.') }}</p>
            <form method="POST" action="{{ route('admin.courses.destroy', $course) }}" class="mt-4"
                  onsubmit="return confirm(@js(__('Delete this course and everything in it?')))">
                @csrf
                @method('DELETE')
                <x-danger-button>{{ __('Delete course') }}</x-danger-button>
            </form>
        </x-card>
    </div>
</x-app-layout>
