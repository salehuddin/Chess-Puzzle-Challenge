<x-guest-layout>
    <x-slot:title>Create account — Chess Puzzle Challenge</x-slot:title>

    <div class="mb-6">
        <h1 class="font-display text-3xl font-black text-neutral-900">Create account</h1>
        <p class="mt-2 text-sm text-neutral-600">An account is free. You only pay for paid challenges.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        @if(! empty($redirectTo))
            <input type="hidden" name="redirect_to" value="{{ $redirectTo }}">
        @endif

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="block w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm password')" />
            <x-text-input id="password_confirmation" class="block w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">
            {{ __('Create account') }}
        </x-primary-button>
    </form>

    <x-legal.links class="mt-4" :pages="['terms', 'privacy']" lead="By creating an account you accept our" />

    <p class="mt-6 text-center text-sm text-neutral-600">
        {{ __('Already have an account?') }}
        <a class="inline-block py-1 font-medium text-neutral-900 underline" href="{{ route('login', array_filter(['redirect_to' => $redirectTo ?? null])) }}">{{ __('Log in') }}</a>
    </p>
</x-guest-layout>
