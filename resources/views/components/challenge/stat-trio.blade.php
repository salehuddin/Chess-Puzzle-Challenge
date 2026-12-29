{{--
    Stat trio — the three stat cards under the hero.

    Props (all required, even if zero):
        puzzleTotal (int)        — number of puzzles in the challenge.
        orderLabel  (string)     — "Solve in order" / "Any order".
        timeLimit   (int)        — time limit in minutes; 0 means "no overall time cap".
        priceMyr    (float)      — price in ringgit (RM).
        priceUsd    (float)      — price in USD.
        awardsMedal (bool)       — false for free challenges (sticker only).
--}}
@props([
    'puzzleTotal' => 0,
    'orderLabel' => '',
    'timeLimit' => 0,
    'priceMyr' => 0,
    'priceUsd' => 0,
    'awardsMedal' => true,
])

<div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
    <div class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-warm">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-neutral-600">Puzzles</p>
        <p class="mt-3 text-5xl font-black text-neutral-900">{{ $puzzleTotal }}</p>
        <p class="mt-2 text-sm text-neutral-600">Curated positions to solve.</p>
    </div>

    <div class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-warm">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-neutral-600">Rules</p>
        <p class="mt-3 text-2xl font-black text-neutral-900">{{ $orderLabel }}</p>
        <p class="mt-2 text-sm text-neutral-600">
            @if((int) $timeLimit > 0)
                Time limit: {{ (int) $timeLimit }} minutes
            @else
                No overall time cap.
            @endif
        </p>
    </div>

    <div class="rounded-2xl border border-neutral-200 border-t-4 border-t-brand bg-white p-6 shadow-warm">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-neutral-600">Price</p>
        <x-ui.price class="mt-3" :myr="$priceMyr" :usd="$priceUsd" />
        <p class="mt-2 text-sm text-neutral-600">{{ $awardsMedal ? 'One-time payment.' : 'Free to play.' }}</p>
    </div>
</div>
