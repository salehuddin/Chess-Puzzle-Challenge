<div>
    <div class="mb-6">
        <h2 class="text-xl font-bold text-neutral-900">Notification preferences</h2>
        <p class="mt-1 text-sm text-neutral-600">Choose which player updates appear in your account and arrive by email.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('notification-preferences-updated')" />

    <div class="overflow-hidden rounded-2xl ring-1 ring-neutral-900/10">
        <table class="w-full table-fixed text-left">
            <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wide text-neutral-600">
                <tr>
                    <th scope="col" class="px-3 py-3 sm:px-4">Update</th>
                    <th scope="col" class="w-20 py-3 text-center">Account</th>
                    <th scope="col" class="w-16 py-3 text-center">Email</th>
                </tr>
            </thead>
            <tbody>
                @foreach($types as $type => $label)
                    <tr class="border-t border-neutral-200" wire:key="preference-{{ $type }}">
                        <th scope="row" class="px-3 py-2 text-sm font-normal text-neutral-700 sm:px-4">{{ $label }}</th>
                        <td class="text-center">
                            <label class="inline-flex h-10 w-10 cursor-pointer items-center justify-center">
                                <x-ui.checkbox wire:model="preferences.{{ $type }}.database" aria-label="{{ $label }} in account" />
                            </label>
                        </td>
                        <td class="text-center">
                            <label class="inline-flex h-10 w-10 cursor-pointer items-center justify-center">
                                <x-ui.checkbox wire:model="preferences.{{ $type }}.mail" aria-label="{{ $label }} by email" />
                            </label>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <button type="button" wire:click="save" class="btn btn-primary mt-5">Save preferences</button>
</div>
