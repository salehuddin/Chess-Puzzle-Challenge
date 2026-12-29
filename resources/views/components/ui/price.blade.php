@props(['myr' => null, 'usd' => null, 'size' => 'md', 'onDark' => false])

@php
    $given = array_filter(['RM' => $myr, 'USD' => $usd], fn ($value) => $value !== null && $value !== '');
    $amounts = array_filter($given, fn ($value) => (float) $value > 0);
    $lines = [];

    foreach ($amounts as $currency => $value) {
        $lines[] = $currency.' '.number_format((float) $value, 2);
    }

    if ($given !== [] && $lines === []) {
        $lines = ['Free'];
    }
@endphp

@if ($lines !== [])
    <div {{ $attributes }}>
        <p @class([
            'font-display font-black leading-tight',
            'text-2xl' => $size !== 'lg',
            'text-3xl sm:text-4xl' => $size === 'lg',
            'text-white' => $onDark,
            'text-neutral-900' => ! $onDark,
        ])>{{ $lines[0] }}</p>

        @isset($lines[1])
            <p @class([
                'text-xs' => $size !== 'lg',
                'text-sm' => $size === 'lg',
                'text-white/70' => $onDark,
                'text-neutral-600' => ! $onDark,
            ])>or {{ $lines[1] }}</p>
        @endisset
    </div>
@endif
