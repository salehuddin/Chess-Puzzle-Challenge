<section>
    <header>
        <h2 class="text-xl font-bold text-neutral-900">
            {{ __('Update password') }}
        </h2>

        <p class="mt-1 text-sm text-neutral-600">
            {{ __('Ensure your account is using a long, random password to stay secure.') }}
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('put')

        <div>
            <x-input-label for="update_password_current_password" :value="__('Current password')" />
            <x-text-input id="update_password_current_password" name="current_password" type="password" class="block w-full" autocomplete="current-password" bag="updatePassword" />
            <x-input-error for="update_password_current_password" bag="updatePassword" name="current_password" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password" :value="__('New password')" />
            <x-text-input id="update_password_password" name="password" type="password" class="block w-full" autocomplete="new-password" bag="updatePassword" />
            <x-input-error for="update_password_password" bag="updatePassword" name="password" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password_confirmation" :value="__('Confirm password')" />
            <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" class="block w-full" autocomplete="new-password" bag="updatePassword" />
            <x-input-error for="update_password_password_confirmation" bag="updatePassword" name="password_confirmation" class="mt-2" />
        </div>

        <div class="flex flex-wrap items-center gap-4">
            <x-primary-button>{{ __('Update password') }}</x-primary-button>

            @if (session('status') === 'password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-neutral-600"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
