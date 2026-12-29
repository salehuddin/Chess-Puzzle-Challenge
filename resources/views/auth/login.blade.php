<x-guest-layout>
    <x-slot:title>Log in — Chess Puzzle Challenge</x-slot:title>

    <div class="mb-6">
        <h1 class="font-display text-3xl font-black text-neutral-900">Log in</h1>
        <p class="mt-2 text-sm text-neutral-600">Log in to continue your challenges.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        @if(! empty($redirectTo))
            <input type="hidden" name="redirect_to" value="{{ $redirectTo }}">
        @endif

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />

            @if (Route::has('password.request'))
                <div class="mt-1 text-right">
                    <a class="inline-block py-1 text-sm font-medium text-neutral-700 underline hover:text-neutral-900" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
                </div>
            @endif
        </div>

        <!-- Remember Me -->
        <div>
            <x-ui.checkbox id="remember_me" name="remember">{{ __('Remember me') }}</x-ui.checkbox>
        </div>

        <x-primary-button class="w-full">
            {{ __('Log in') }}
        </x-primary-button>
    </form>

    <p class="mt-6 text-center text-sm text-neutral-600">
        {{ __('New here?') }}
        <a class="inline-block py-1 font-medium text-neutral-900 underline" href="{{ route('register', array_filter(['redirect_to' => $redirectTo ?? null])) }}">{{ __('Get started') }}</a>
    </p>
</x-guest-layout>
