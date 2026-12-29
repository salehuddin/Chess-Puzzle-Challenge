@props(['disabled' => false, 'bag' => 'default'])

@php
    $field = (string) $attributes->get('name');
    $invalid = $field !== '' && isset($errors) && $errors->getBag($bag)->has($field);

    if ($invalid) {
        $attributes = $attributes->merge([
            'aria-invalid' => 'true',
            'aria-describedby' => ($attributes->get('id') ?? $field).'-error',
        ]);
    }
@endphp

<input @disabled($disabled) {{ $attributes->class(['input w-full', $invalid ? 'input-error' : 'border-neutral-500']) }}>
