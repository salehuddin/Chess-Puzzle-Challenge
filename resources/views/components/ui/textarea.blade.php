@props(['disabled' => false])

@php
    $field = (string) $attributes->get('name');
    $invalid = $field !== '' && isset($errors) && $errors->has($field);

    if ($invalid) {
        $attributes = $attributes->merge([
            'aria-invalid' => 'true',
            'aria-describedby' => ($attributes->get('id') ?? $field).'-error',
        ]);
    }
@endphp

<textarea @disabled($disabled) {{ $attributes->class(['textarea w-full', $invalid ? 'textarea-error' : 'border-neutral-500']) }}>{{ $slot }}</textarea>
