<x-guest-layout>
    <x-slot:title>Confirm your password — Chess Puzzle Challenge</x-slot:title>

    <div class="mb-6">
        <h1 class="font-display text-3xl font-black text-neutral-900">Confirm your password</h1>
        <p class="mt-2 text-sm text-neutral-600">This is a secure area. Enter your password to continue.</p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">
            {{ __('Confirm') }}
        </x-primary-button>
    </form>
</x-guest-layout>
