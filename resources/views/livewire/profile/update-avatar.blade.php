<section>
    <header>
        <h2 class="text-xl font-bold text-neutral-900">
            {{ __('Avatar') }}
        </h2>

        <p class="mt-1 text-sm text-neutral-600">
            {{ __('Upload a square image (JPG, PNG, or WebP, max 1 MB). Used as your profile picture in the navigation and public profile.') }}
        </p>
    </header>

    <div class="mt-6 flex flex-col items-start gap-6 sm:flex-row">
        {{-- Current avatar preview --}}
        <div class="shrink-0">
            @if($currentAvatar)
                <img src="{{ Storage::url($currentAvatar) }}" alt="Your current avatar" class="h-20 w-20 rounded-full border-2 border-neutral-200 object-cover" />
            @else
                <div class="grid h-20 w-20 place-items-center rounded-full bg-neutral-900 text-2xl font-bold text-white" aria-hidden="true">
                    {{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
                </div>
            @endif
        </div>

        {{-- Upload controls --}}
        <div class="w-full min-w-0 flex-1 space-y-4">
            <div>
                <x-input-label for="avatar_photo" :value="__('Profile photo')" />
                <input
                    id="avatar_photo"
                    type="file"
                    wire:model="photo"
                    accept="image/jpeg,image/png,image/webp"
                    class="file-input w-full border-neutral-500"
                    @error('photo') aria-invalid="true" aria-describedby="avatar_photo-error" @enderror
                />
                <x-input-error for="avatar_photo" :messages="$errors->get('photo')" class="mt-2" />
            </div>

            {{-- Preview of pending upload --}}
            @if($photo && $photo->isPreviewable())
                <div class="flex flex-wrap items-center gap-3">
                    <img src="{{ $photo->temporaryUrl() }}" alt="Preview of the new avatar" class="h-16 w-16 rounded-full border-2 border-neutral-200 object-cover" />
                    <button type="button" wire:click="save" wire:loading.attr="disabled" class="btn btn-primary">
                        <span wire:loading.remove wire:target="save">Save avatar</span>
                        <span wire:loading wire:target="save">Uploading...</span>
                    </button>
                    <button type="button" wire:click="$set('photo', null)" class="btn btn-ghost">
                        Cancel
                    </button>
                </div>
            @endif

            @if($currentAvatar && !$photo)
                <button type="button" wire:click="remove" wire:confirm="Remove your avatar?" class="btn btn-outline btn-error">
                    Remove avatar
                </button>
            @endif
        </div>
    </div>
</section>
