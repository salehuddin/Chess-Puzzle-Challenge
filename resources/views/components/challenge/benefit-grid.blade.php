{{--
    "Plus all this" benefit grid. The copy is shared by every challenge, so
    only claim features that exist. Per-challenge benefits would need a
    `benefits` field on the challenge.
--}}

@php
    $benefits = [
        [
            'icon'  => '📱',
            'title' => 'Solve anywhere',
            'body'  => 'Play on web or mobile. Solved puzzles are saved to your account, so you can carry on from another device.',
        ],
        [
            'icon'  => '🧩',
            'title' => 'Curated puzzles',
            'body'  => 'Hand-picked from the Lichess puzzle database for this challenge — no filler, no random moves.',
        ],
        [
            'icon'  => '⏱',
            'title' => 'Set your own pace',
            'body'  => 'No deadlines. Take a week or take a year — your enrollment stays open until you finish.',
        ],
    ];
@endphp

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
    @foreach($benefits as $benefit)
        <div class="flex h-full flex-col rounded-2xl border border-neutral-200 bg-white p-6 shadow-warm">
            <div class="grid h-12 w-12 place-items-center rounded-xl bg-neutral-100 text-2xl text-neutral-900">
                {{ $benefit['icon'] }}
            </div>
            <h3 class="mt-4 font-display text-lg font-black text-neutral-900">
                {{ $benefit['title'] }}
            </h3>
            <p class="mt-2 text-sm leading-relaxed text-neutral-600">
                {{ $benefit['body'] }}
            </p>
        </div>
    @endforeach
</div>
