<x-app-layout>
    <x-slot name="title">{{ __('Courses') }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('Courses') }}</h1>
                <p class="text-sm text-slate-500">{{ __('Create programs and manage their daily lessons.') }}</p>
            </div>
            <x-link-button :href="route('admin.courses.create')">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                {{ __('New course') }}
            </x-link-button>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <x-card class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-3">{{ __('Course') }}</th>
                            <th class="px-6 py-3">{{ __('Status') }}</th>
                            <th class="px-6 py-3">{{ __('Days') }}</th>
                            <th class="px-6 py-3">{{ __('Learners') }}</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($courses as $course)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-4">
                                    <a href="{{ route('admin.courses.show', $course) }}" class="font-medium text-slate-900 hover:text-indigo-600">{{ $course->title }}</a>
                                </td>
                                <td class="px-6 py-4"><x-badge :tone="$course->is_published ? 'emerald' : 'amber'">{{ $course->is_published ? __('Published') : __('Draft') }}</x-badge></td>
                                <td class="px-6 py-4 text-slate-600">{{ $course->days_count }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $course->enrollments_count }}</td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.courses.show', $course) }}" class="font-medium text-indigo-600 hover:text-indigo-500">{{ __('Manage') }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-slate-500">
                                    {{ __('No courses yet.') }}
                                    <a href="{{ route('admin.courses.create') }}" class="font-medium text-indigo-600 hover:text-indigo-500">{{ __('Create your first course') }}</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <div class="mt-6">{{ $courses->links() }}</div>
    </div>
</x-app-layout>
