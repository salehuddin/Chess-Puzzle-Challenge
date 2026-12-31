<section class="space-y-6">
    <header>
        <h2 class="text-xl font-bold text-neutral-900">
            {{ __('Delete account') }}
        </h2>

        <p class="mt-1 text-sm text-neutral-600">
            {{ __('Once your account is deleted, your account and its data are permanently deleted from the site. Copies may remain for a while in backups and server logs.') }}
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('Delete account') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" labelledby="confirm-user-deletion-title" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 id="confirm-user-deletion-title" class="text-xl font-bold text-neutral-900">
                {{ __('Are you sure you want to delete your account?') }}
            </h2>

            <p class="mt-1 text-sm text-neutral-600">
                {{ __('Once your account is deleted, your account and its data are permanently deleted from the site, including your orders, challenges and any medal request. Please enter your password to confirm you would like to permanently delete your account.') }}
            </p>

            <div class="mt-6">
                <x-input-label for="delete_user_password" :value="__('Password')" />

                <x-text-input
                    id="delete_user_password"
                    name="password"
                    type="password"
                    class="block w-full sm:w-3/4"
                    autocomplete="current-password"
                    bag="userDeletion"
                />

                <x-input-error for="delete_user_password" bag="userDeletion" name="password" class="mt-2" />
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button>
                    {{ __('Delete account') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
