<x-app-layout>
    <x-slot name="title">{{ __('New admin') }}</x-slot>

    <x-slot name="header">
        <a href="{{ route('admin.admins.index') }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; {{ __('Admins') }}</a>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ __('New admin') }}</h1>
    </x-slot>

    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <x-card class="p-6 sm:p-8">
            <p class="mb-6 rounded-xl bg-indigo-50 px-4 py-3 text-sm text-indigo-800">
                {{ __('No email is sent. Share the email and password with the new admin yourself — they can change the password from their Profile page.') }}
            </p>

            <form method="POST" action="{{ route('admin.admins.store') }}" class="space-y-6">
                @csrf

                <div>
                    <x-input-label for="name" :value="__('Name')" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required autofocus autocomplete="off" />
                    <x-input-error class="mt-2" :messages="$errors->get('name')" />
                </div>

                <div>
                    <x-input-label for="email" :value="__('Email')" />
                    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" required autocomplete="off" />
                    <x-input-error class="mt-2" :messages="$errors->get('email')" />
                </div>

                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <x-input-label for="password" :value="__('Password')" />
                        <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" required autocomplete="new-password" />
                        <x-input-error class="mt-2" :messages="$errors->get('password')" />
                    </div>
                    <div>
                        <x-input-label for="password_confirmation" :value="__('Confirm password')" />
                        <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" required autocomplete="new-password" />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3">
                    <x-link-button variant="secondary" :href="route('admin.admins.index')">{{ __('Cancel') }}</x-link-button>
                    <x-primary-button>{{ __('Create admin') }}</x-primary-button>
                </div>
            </form>
        </x-card>
    </div>
</x-app-layout>
