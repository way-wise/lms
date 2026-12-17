<x-app-layout>
    <x-slot name="title">{{ __('Admins') }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('Admins') }}</h1>
                <p class="text-sm text-slate-500">{{ __('People who can manage courses and see learner answers.') }}</p>
            </div>
            <x-link-button :href="route('admin.admins.create')">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                {{ __('New admin') }}
            </x-link-button>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <x-card class="overflow-hidden">
            <ul class="divide-y divide-slate-100">
                @foreach ($admins as $admin)
                    <li class="flex items-center gap-4 px-6 py-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-sm font-semibold text-indigo-700">
                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($admin->name, 0, 1)) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="font-medium text-slate-900 truncate">
                                {{ $admin->name }}
                                @if ($admin->is(Auth::user()))
                                    <span class="text-sm font-normal text-slate-400">({{ __('you') }})</span>
                                @endif
                            </p>
                            <p class="text-sm text-slate-500 truncate">{{ $admin->email }}</p>
                        </div>
                        <span class="text-xs text-slate-400">{{ __('Added :date', ['date' => $admin->created_at->format('M j, Y')]) }}</span>
                    </li>
                @endforeach
            </ul>
        </x-card>
    </div>
</x-app-layout>
