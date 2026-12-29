<x-guest-layout>
    <x-slot:title>Reset your password — Chess Puzzle Challenge</x-slot:title>

    <div class="mb-6">
        <h1 class="font-display text-3xl font-black text-neutral-900">Reset your password</h1>
        <p class="mt-2 text-sm text-neutral-600">Enter your email address and we'll send you a link to choose a new password.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">
            {{ __('Email password reset link') }}
        </x-primary-button>
    </form>
</x-guest-layout>
