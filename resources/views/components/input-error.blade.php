@props(['messages' => null, 'for' => null, 'name' => null, 'bag' => 'default'])

@php
    // Pass name (and bag) instead of messages to read them from that error bag.
    if ($name !== null && isset($errors)) {
        $messages ??= $errors->getBag($bag)->get($name);
    }
@endphp

@if ($messages)
    @php
        // Find the field these messages belong to, so the input's aria-describedby resolves.
        $for ??= isset($errors) ? array_search((array) $messages, $errors->getBag($bag)->getMessages(), true) : false;
    @endphp

    <ul @if ($for) id="{{ $for }}-error" @endif {{ $attributes->merge(['class' => 'space-y-1 text-sm font-medium text-error']) }}>
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
