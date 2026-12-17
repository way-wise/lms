<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            {{-- Welcome --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">
                        {{ __('Welcome back, :name!', ['name' => Auth::user()->name]) }}
                    </h3>
                    <p class="mt-1 text-sm text-gray-600">
                        {{ __('Here is an overview of your learning progress.') }}
                    </p>
                </div>
            </div>

            {{-- Stats --}}
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                @foreach ([
                    ['label' => __('Enrolled Courses'), 'value' => 0],
                    ['label' => __('Completed Courses'), 'value' => 0],
                    ['label' => __('Certificates'), 'value' => 0],
                ] as $stat)
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <p class="text-sm font-medium text-gray-500">{{ $stat['label'] }}</p>
                        <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $stat['value'] }}</p>
                    </div>
                @endforeach
            </div>

            {{-- My Courses --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">{{ __('My Courses') }}</h3>
                    <div class="mt-4 rounded-md border border-dashed border-gray-300 p-8 text-center">
                        <p class="text-sm text-gray-600">
                            {{ __("You haven't enrolled in any courses yet.") }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
