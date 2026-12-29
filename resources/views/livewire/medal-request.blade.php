<x-slot name="title">Request your medal — Chess Puzzle Challenge</x-slot>

<div class="mx-auto max-w-3xl">
    <p class="mb-4">
        <a href="{{ route('dashboard') }}" class="inline-block py-1 text-sm font-medium text-neutral-600 hover:text-neutral-900 hover:underline">&larr; Back to dashboard</a>
    </p>

    @if($alreadyRequested)
        <x-ui.page-header title="Medal already requested" />

        <x-ui.card>
            <p class="text-neutral-700">We have your medal request for <strong>{{ $challenge->name }}</strong>. Medals are sent from our warehouse within Malaysia, and the tracking number is sent by email.</p>
            <a href="{{ route('enrollments.show', $enrollment) }}" class="btn btn-primary mt-4">Track my medal</a>
        </x-ui.card>
    @else
        <x-ui.page-header title="Request your medal" :subtitle="'You finished '.$challenge->name.'. Confirm where to send your medal.'" />

        <form wire:submit="requestMedal" class="space-y-6">
            <x-ui.card class="sm:p-8">
                <h2 class="text-xl font-bold text-neutral-900">Shipping address</h2>
                <p class="mt-1 text-sm text-neutral-600">Medals are sent from our warehouse within Malaysia. The tracking number is sent by email.</p>

                <div class="mt-6 space-y-6">
                    <div>
                        <x-input-label for="addressLine1" value="Address line 1" />
                        <x-text-input id="addressLine1" name="addressLine1" type="text" wire:model="addressLine1" autocomplete="address-line1" aria-required="true" placeholder="House number and street" />
                        <x-input-error for="addressLine1" :messages="$errors->get('addressLine1')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="addressLine2" value="Address line 2 (optional)" />
                        <x-text-input id="addressLine2" name="addressLine2" type="text" wire:model="addressLine2" autocomplete="address-line2" placeholder="Apartment, suite, unit" />
                        <x-input-error for="addressLine2" :messages="$errors->get('addressLine2')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <x-input-label for="city" value="City" />
                            <x-text-input id="city" name="city" type="text" wire:model="city" autocomplete="address-level2" aria-required="true" />
                            <x-input-error for="city" :messages="$errors->get('city')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="state" value="State / province" />
                            <x-text-input id="state" name="state" type="text" wire:model="state" autocomplete="address-level1" aria-required="true" />
                            <x-input-error for="state" :messages="$errors->get('state')" class="mt-2" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <x-input-label for="postcode" value="Postal code" />
                            <x-text-input id="postcode" name="postcode" type="text" wire:model="postcode" autocomplete="postal-code" aria-required="true" />
                            <x-input-error for="postcode" :messages="$errors->get('postcode')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="country" value="Country" />
                            <x-text-input id="country" name="country" type="text" wire:model="country" autocomplete="country" aria-required="true" />
                            <x-input-error for="country" :messages="$errors->get('country')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-ui.checkbox id="saveToProfile" wire:model="saveToProfile">Also update my default profile address with these details</x-ui.checkbox>
                    </div>
                </div>
            </x-ui.card>

            {{-- Primary first on phones; reversed so it sits on the right on wider screens. --}}
            <div class="flex flex-col gap-3 sm:flex-row-reverse">
                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="requestMedal">
                    <span wire:loading wire:target="requestMedal" class="loading loading-spinner loading-sm" aria-hidden="true"></span>
                    Request my medal
                </button>
                <button type="button" wire:click="requestLater" class="btn btn-ghost">
                    I'll request it later
                </button>
            </div>
        </form>
    @endif
</div>
