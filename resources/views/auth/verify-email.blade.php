<x-guest-layout>
    <x-slot:title>Verify your email — Chess Puzzle Challenge</x-slot:title>

    <div class="mb-6">
        <h1 class="font-display text-3xl font-black text-neutral-900">Verify your email</h1>
        <p class="mt-2 text-sm text-neutral-600">Click the link we emailed to you. If it didn't arrive, we can send another.</p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <x-auth-session-status class="mb-4" :status="__('A new verification link has been sent to the email address you provided during registration.')" />
    @endif

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf

        <x-primary-button class="w-full">
            {{ __('Resend verification email') }}
        </x-primary-button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-3">
        @csrf

        <button type="submit" class="btn btn-ghost w-full">
            {{ __('Log out') }}
        </button>
    </form>
</x-guest-layout>
