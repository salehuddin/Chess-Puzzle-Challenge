@php
    $status = session('status');

    // Breeze uses these keys as flags; the profile and auth pages show their own wording for them.
    $internalKeys = ['profile-updated', 'password-updated', 'verification-link-sent'];
@endphp

@if (is_string($status) && $status !== '' && ! in_array($status, $internalKeys, true))
    <div role="status" {{ $attributes->merge(['class' => 'rounded-xl border border-neutral-200 border-l-4 border-l-brand bg-white px-4 py-3 text-sm font-medium text-neutral-800']) }}>
        {{ $status }}
    </div>
@endif
