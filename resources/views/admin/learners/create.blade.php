<x-app-layout>
    <x-slot name="title">{{ __('Add learner') }}</x-slot>

    <x-slot name="header">
        <a href="{{ route('admin.learners.index') }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; {{ __('Learners') }}</a>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ __('Add learner') }}</h1>
    </x-slot>

    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <x-card class="p-6 sm:p-8">
            <p class="mb-6 rounded-xl bg-indigo-50 px-4 py-3 text-sm text-indigo-800">
                {{ __('We will email the learner a link to choose their own password. The link is valid for :days days, and they get access to every published course.', ['days' => \App\Models\User::INVITATION_VALID_DAYS]) }}
            </p>

            <form method="POST" action="{{ route('admin.learners.store') }}" class="space-y-6">
                @csrf

                <div>
                    <x-input-label for="name" :value="__('Full name')" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required autofocus autocomplete="off" />
                    <x-input-error class="mt-2" :messages="$errors->get('name')" />
                </div>

                <div>
                    <x-input-label for="email" :value="__('Email')" />
                    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" required autocomplete="off" />
                    <x-input-error class="mt-2" :messages="$errors->get('email')" />
                </div>

                <div class="flex items-center justify-end gap-3">
                    <x-link-button variant="secondary" :href="route('admin.learners.index')">{{ __('Cancel') }}</x-link-button>
                    <x-primary-button>{{ __('Add & send invitation') }}</x-primary-button>
                </div>
            </form>
        </x-card>
    </div>
</x-app-layout>
