<section>
    <header>
        <h2 class="text-xl font-bold text-neutral-900">
            {{ __('Profile information') }}
        </h2>

        <p class="mt-1 text-sm text-neutral-600">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" class="block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="username" :value="__('Username')" />
            <div class="join w-full">
                <span class="join-item flex shrink-0 items-center border border-neutral-500 bg-neutral-100 px-2 text-xs text-neutral-600 sm:px-3 sm:text-sm">chesspuzzlechallenge.com/u/</span>
                <x-text-input id="username" name="username" type="text" class="join-item min-w-0 flex-1" :value="old('username', $user->username)" placeholder="your-username" autocomplete="username" />
            </div>
            <p class="mt-1 text-xs text-neutral-600">Lowercase letters, numbers, and hyphens only (3–30 characters). Required for a public profile.</p>
            <x-input-error class="mt-2" :messages="$errors->get('username')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" class="block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-neutral-800">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="inline-block py-1 underline text-sm text-neutral-600 hover:text-neutral-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-neutral-800">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div>
            <x-input-label for="bio" :value="__('Bio')" />
            <x-ui.textarea id="bio" name="bio" rows="3" maxlength="500" placeholder="Tell others about yourself...">{{ old('bio', $user->bio) }}</x-ui.textarea>
            <p class="mt-1 text-xs text-neutral-600">{{ strlen($user->bio ?? '') }}/500 characters</p>
            <x-input-error class="mt-2" :messages="$errors->get('bio')" />
        </div>

        <div class="flex items-start gap-3">
            <input type="hidden" name="profile_is_public" value="0" />
            <x-ui.checkbox
                id="profile_is_public"
                name="profile_is_public"
                value="1"
                :checked="(bool) old('profile_is_public', $user->profile_is_public)"
                :disabled="! $user->username"
                :title="$user->username ? false : 'Set a username first'"
            />
            <div class="min-w-0">
                <label for="profile_is_public" class="block text-sm font-medium text-neutral-800">Make profile public</label>
                <p class="text-xs text-neutral-600">
                    @if($user->username)
                        Others can view your profile at <a href="{{ route('profile.show', $user->username) }}" target="_blank" class="inline-block break-all py-1 text-neutral-900 underline">{{ url('/u/' . $user->username) }}</a>
                    @else
                        Set a username above to enable your public profile.
                    @endif
                </p>
                <x-input-error class="mt-2" :messages="$errors->get('profile_is_public')" />
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-4">
            <x-primary-button>{{ __('Save changes') }}</x-primary-button>

            @if($user->isPubliclyViewable())
                <a href="{{ route('profile.show', $user->username) }}" target="_blank" class="btn btn-ghost gap-1">
                    View public profile
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </a>
            @endif

            @if (session('status') === 'profile-updated' && session('saved-form') === 'profile')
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
