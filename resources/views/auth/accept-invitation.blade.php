<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-slate-900">{{ __('Welcome, :name!', ['name' => $user->name]) }}</h1>
        <p class="mt-1 text-sm text-slate-600">{{ __('Choose a password to activate your account. You will use it with :email to log in.', ['email' => $user->email]) }}</p>
    </div>

    <form method="POST" action="{{ $action }}">
        @csrf

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autofocus autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm password')" />
            <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
        </div>

        <x-primary-button class="mt-6 w-full">{{ __('Activate my account') }}</x-primary-button>
    </form>
</x-guest-layout>
