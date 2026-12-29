@php
    $status = session('status');

    // Breeze uses these keys as flags; the profile and auth pages show their own wording for them.
    $internalKeys = ['profile-updated', 'password-updated', 'verification-link-sent'];
@endphp

@if (is_string($status) && $status !== '' && ! in_array($status, $internalKeys, true))
    <div role="status" {{ $attributes->merge(['class' => 'rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800']) }}>
        {{ $status }}
    </div>
@endif
