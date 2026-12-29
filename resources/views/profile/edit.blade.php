<x-app-layout>
    <x-slot:title>Profile — Chess Puzzle Challenge</x-slot:title>

    <div class="mx-auto max-w-3xl">
        <x-ui.page-header title="Profile" subtitle="Your public profile, delivery address and account settings." />

        <div class="space-y-6">
            <x-ui.card class="sm:p-8">
                @livewire('profile.update-avatar')
            </x-ui.card>

            <x-ui.card class="sm:p-8">
                @include('profile.partials.update-profile-information-form')
            </x-ui.card>

            <x-ui.card class="sm:p-8">
                @include('profile.partials.update-shipping-address-form')
            </x-ui.card>

            <x-ui.card class="sm:p-8">
                @include('profile.partials.update-password-form')
            </x-ui.card>

            <x-ui.card class="sm:p-8">
                @livewire('profile.notification-preferences')
            </x-ui.card>

            {{-- Destructive action, set apart from the rest. --}}
            <div class="border-t border-neutral-200 pt-8">
                <x-ui.card class="border border-error/40 sm:p-8">
                    @include('profile.partials.delete-user-form')
                </x-ui.card>
            </div>
        </div>
    </div>
</x-app-layout>
