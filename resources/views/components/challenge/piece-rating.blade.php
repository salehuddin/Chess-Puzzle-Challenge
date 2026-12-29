@props([
    'label' => null,
    'selected' => '0',
    'onPick' => null,
    'size' => 'md',
])

@php
    $sizes = ['sm' => 'w-8 h-8 text-2xl', 'md' => 'w-10 h-10 text-3xl sm:w-12 sm:h-12 sm:text-4xl', 'lg' => 'w-12 h-12 text-4xl sm:w-14 sm:h-14 sm:text-5xl'];

    // Unicode chess glyphs (pawn to queen). U+FE0E forces text style, never emoji.
    $pieces = [1 => "\u{265F}\u{FE0E}", 2 => "\u{265E}\u{FE0E}", 3 => "\u{265D}\u{FE0E}", 4 => "\u{265C}\u{FE0E}", 5 => "\u{265B}\u{FE0E}"];

    $rating = max(0, min(5, (int) $selected));
@endphp

@if($onPick)
    <div class="inline-flex items-center gap-1.5 sm:gap-2" x-data="{ hover: 0 }" role="group" aria-label="{{ $label ?: 'Rating' }}">
        @for($i = 1; $i <= 5; $i++)
            <button
                type="button"
                @mouseover="hover = {{ $i }}"
                @mouseleave="hover = 0"
                @click="{{ $onPick }}({{ $i }})"
                class="rounded-md transition-transform duration-200 hover:scale-110 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900"
                aria-label="Rate {{ $i }} of 5"
                :aria-pressed="(Number({{ $selected }}) === {{ $i }}).toString()"
            >
                <span
                    aria-hidden="true"
                    class="{{ $sizes[$size] }} flex items-center justify-center leading-none transition-colors duration-200"
                    :class="(hover > 0 ? hover : {{ $selected }}) >= {{ $i }} ? 'text-neutral-900' : 'text-neutral-300'"
                >{{ $pieces[$i] }}</span>
            </button>
        @endfor
    </div>
@else
    <div
        class="inline-flex items-center gap-1.5 sm:gap-2"
        role="img"
        aria-label="{{ trim(($label ? $label.': ' : '').$rating.' out of 5') }}"
    >
        @for($i = 1; $i <= 5; $i++)
            <span
                aria-hidden="true"
                class="{{ $sizes[$size] }} flex items-center justify-center leading-none {{ $i <= $rating ? 'text-neutral-900' : 'text-neutral-300' }}"
            >{{ $pieces[$i] }}</span>
        @endfor
    </div>
@endif
