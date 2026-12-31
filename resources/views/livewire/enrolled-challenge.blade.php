<x-slot name="title">{{ $challenge->name }} status — Chess Puzzle Challenge</x-slot>

@php
    $earnsMedal = $enrollment->earnsMedal();
    $startFree = $derivedStatus === 'pending' && $enrollment->orderItem?->order?->unpaidFreeChallenge() !== null;

    [$statusTone, $statusLabel] = match ($derivedStatus) {
        'pending' => $startFree ? ['neutral', 'Ready to start'] : ['warning', 'Awaiting payment'],
        'failed' => ['error', 'Payment failed'],
        'refunded' => ['neutral', 'Refunded'],
        'active' => ['neutral', 'In progress'],
        'completed' => ['success', $earnsMedal ? 'Completed' : 'Sticker earned'],
        'medal_pending' => ['brand', 'Medal to claim'],
        'preparing' => ['neutral', 'Being prepared'],
        'shipped' => ['dark', $fulfillment?->delivered_at || $fulfillment?->status === 'delivered' ? 'Delivered' : 'Shipped'],
        default => ['neutral', ucfirst($derivedStatus)],
    };

    // The one next step for this page: [heading, text, button label, link].
    $orderId = $enrollment->orderItem?->order_id;
    $isLocked = in_array($derivedStatus, ['failed', 'refunded'], true);
    $hasNoPuzzles = $totalPuzzles === 0;
    $nextStep = match (true) {
        $derivedStatus === 'active' && $hasNoPuzzles => null,
        $derivedStatus === 'active' => ['Pick up where you left off', 'Your progress is saved.', 'Continue playing', route('play', $enrollment)],
        $startFree => ['Ready when you are', 'This challenge is free.', 'Start challenge', route('challenges.enroll', $challenge)],
        $derivedStatus === 'pending' && $orderId !== null => [
            'Your spot is reserved',
            $canPay ? 'Complete payment to start playing.' : "Online payment isn't open yet.",
            $canPay ? 'Complete payment' : 'View order',
            route('checkout.show', $orderId),
        ],
        $derivedStatus === 'medal_pending', $derivedStatus === 'completed' && $earnsMedal && ! $fulfillment => ['You finished the challenge', 'Confirm your shipping address to claim your physical medal.', 'Claim your medal', route('medal-request', $enrollment)],
        $derivedStatus === 'shipped' && filled($fulfillment?->tracking_url) => ['Track your medal', 'Follow it on the courier website.', 'Track package', $fulfillment->tracking_url],
        default => null,
    };

    $isFinished = in_array($derivedStatus, ['completed', 'medal_pending', 'preparing', 'shipped'], true);
    $showProgress = $derivedStatus !== 'pending';
    $percent = $totalPuzzles > 0 ? (int) round(($completedPuzzles / $totalPuzzles) * 100) : 0;

    $isStickerEarned = $sticker && $sticker->unlocked_at !== null;
    $stickerImage = $challenge->sticker_artwork ?: $challenge->poster_image;

    // Keys as saved by the medal request; line1/line2/name cover addresses entered by staff.
    $address = $fulfillment?->address_snapshot ?? [];
    $addressLines = array_values(array_filter([
        $address['name'] ?? null,
        $address['address_line1'] ?? $address['line1'] ?? null,
        $address['address_line2'] ?? $address['line2'] ?? null,
        trim(($address['postcode'] ?? '').' '.($address['city'] ?? '')),
        $address['state'] ?? null,
        $address['country'] ?? null,
    ], fn ($line) => filled($line)));

    $icons = [
        'purchased' => 'M5 13l4 4L19 7',
        'completed' => 'M8 4h8v5a4 4 0 01-8 0V4zM8 6H5a3 3 0 003 4m8-4h3a3 3 0 01-3 4m-4 3v4m-4 3h8',
        'preparing' => 'M20 7l-8-4-8 4 8 4 8-4zM4 7v10l8 4 8-4V7M12 11v10',
        'shipped' => 'M3 6h11v10H3zM14 10h4l3 3v3h-7M7 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3zm10 0a1.5 1.5 0 100-3 1.5 1.5 0 000 3z',
    ];

    $steps = [
        ['purchased', 'Purchased', ! in_array($derivedStatus, ['pending', 'failed', 'refunded'], true)],
        ['completed', $derivedStatus === 'active' ? 'In progress' : 'Challenge completed', $isFinished],
        ['preparing', 'Preparing', in_array($derivedStatus, ['preparing', 'shipped'], true)],
        ['shipped', $statusLabel === 'Delivered' ? 'Delivered' : 'Shipped', $derivedStatus === 'shipped'],
    ];

    [$medalHeading, $medalText] = match ($derivedStatus) {
        'pending' => ['Awaiting payment', 'The puzzles unlock once your payment is complete.'],
        'active' => ['Not earned yet', 'Solve every puzzle to claim your medal.'],
        'completed', 'medal_pending' => ['Ready to claim', 'We send it once you confirm your shipping address.'],
        'preparing' => ['Preparing for shipment', 'We are packing your medal. Tracking details will follow.'],
        'shipped' => [$statusLabel, 'Your medal has left our warehouse.'],
        default => [$statusLabel, ''],
    };

    $history = collect($challengeProgress)->reverse()->values();
@endphp

<div>
    <nav class="mb-4 flex min-w-0 items-center gap-1.5 text-sm text-neutral-600" aria-label="Breadcrumb">
        <a href="{{ route('dashboard') }}" class="inline-flex min-h-6 items-center underline underline-offset-4 hover:text-neutral-900">Dashboard</a>
        <span aria-hidden="true">/</span>
        <span class="truncate">{{ $challenge->name }}</span>
    </nav>

    <x-ui.page-header :title="$challenge->name" eyebrow="Challenge status" class="mb-4!">
        <x-slot name="actions">
            <a href="{{ route('challenges.show', $challenge) }}" class="btn btn-ghost max-sm:px-0" wire:navigate>View challenge page</a>
        </x-slot>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-2">
        <x-ui.level-badge :challenge="$challenge" />
        <x-ui.badge :tone="$statusTone">{{ $statusLabel }}</x-ui.badge>
    </div>

    @if($nextStep)
        <x-ui.card class="mb-6 flex flex-col gap-4 border-l-4 border-brand sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold text-neutral-900">{{ $nextStep[0] }}</h2>
                <p class="mt-1 text-sm text-neutral-600">{{ $nextStep[1] }}</p>
            </div>
            <a href="{{ $nextStep[3] }}" class="btn btn-primary shrink-0"
               @if($derivedStatus === 'shipped') target="_blank" rel="noopener noreferrer" @endif>{{ $nextStep[2] }}</a>
        </x-ui.card>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-6 lg:order-2">
            {{-- Progress --}}
            @if($showProgress && ! empty($orderedPuzzleIds))
                <x-ui.card>
                    <h2 class="text-xl font-bold text-neutral-900">Progress</h2>
                    <p class="mb-4 mt-1 text-sm text-neutral-600">{{ $completedPuzzles }} / {{ $totalPuzzles }} solved · {{ $percent }}%</p>

                    <div class="mb-3 grid gap-1" style="--progress-cols: {{ min(count($orderedPuzzleIds), 15) }}; grid-template-columns: repeat(var(--progress-cols), minmax(0, 1fr))">
                        @foreach($orderedPuzzleIds as $index => $puzzleId)
                            @php($solved = in_array($puzzleId, $solvedPuzzleIds))
                            <div
                                class="h-3.5 rounded-sm border {{ $solved ? 'bg-brand border-neutral-900/30' : 'bg-neutral-100 border-neutral-300' }}"
                                title="Puzzle {{ $index + 1 }}{{ $solved ? ' (solved)' : '' }}"
                            ></div>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-center gap-3 text-xs text-neutral-600">
                        <span class="flex items-center gap-1.5"><span class="inline-block h-3 w-3 rounded-sm border border-neutral-900/30 bg-brand"></span>Solved</span>
                        <span class="flex items-center gap-1.5"><span class="inline-block h-3 w-3 rounded-sm border border-neutral-300 bg-neutral-100"></span>Remaining</span>
                    </div>
                </x-ui.card>
            @endif

            {{-- Sticker --}}
            <x-ui.card>
                <h2 class="mb-4 text-xl font-bold text-neutral-900">{{ $isStickerEarned ? 'Sticker earned' : 'Sticker to earn' }}</h2>
                <div class="flex items-center gap-4">
                    <div @class(['h-24 w-24 shrink-0', 'opacity-40 grayscale' => ! $isStickerEarned])>
                        @if($stickerImage)
                            <img src="{{ Storage::url($stickerImage) }}" alt="{{ $challenge->name }} sticker" class="h-full w-full object-contain">
                        @else
                            <div class="grid h-full w-full place-items-center rounded-full bg-brand text-4xl text-neutral-900" aria-hidden="true">♟&#xFE0E;</div>
                        @endif
                    </div>
                    <div class="min-w-0">
                        @if($isStickerEarned)
                            <p class="text-sm text-neutral-600">Unlocked {{ $sticker->unlocked_at->format('M j, Y') }}</p>
                            <a href="{{ route('hall-of-fame') }}" class="mt-2 inline-flex min-h-6 items-center text-sm font-semibold text-neutral-700 underline underline-offset-4 hover:text-neutral-900" wire:navigate>View in Hall of Fame</a>
                        @else
                            <p class="text-sm text-neutral-600">{{ $hasNoPuzzles ? 'The puzzles for this challenge are not ready yet.' : 'Solve all '.$totalPuzzles.' puzzles to unlock this sticker.' }}</p>
                        @endif
                    </div>
                </div>
            </x-ui.card>
        </div>

        <div class="min-w-0 space-y-6 lg:col-span-2">
            {{-- Medal; a free challenge has none --}}
            @if($isLocked)
            <x-ui.card>
                <h2 class="mb-2 text-xl font-bold text-neutral-900">{{ $statusLabel }}</h2>
                <p class="text-sm text-neutral-600">{{ $enrollment->lockedReason() }}</p>
            </x-ui.card>
            @elseif(! $earnsMedal && $challenge->awardsMedal())
            <x-ui.card>
                <h2 class="mb-2 text-xl font-bold text-neutral-900">Your medal</h2>
                <p class="text-sm text-neutral-600">There is no medal request for this enrollment.</p>
            </x-ui.card>
            @elseif(! $earnsMedal)
            <x-ui.card>
                <h2 class="mb-2 text-xl font-bold text-neutral-900">Your reward</h2>
                <p class="text-sm text-neutral-600">{{ match (true) {
                    $derivedStatus === 'pending' => 'Start the challenge to unlock the puzzles.',
                    $isStickerEarned => 'You finished this free challenge. Its reward is the digital sticker.',
                    default => 'Solve every puzzle to earn the digital sticker. This free challenge has no physical medal.',
                } }}</p>
            </x-ui.card>
            @else
            <x-ui.card>
                <h2 class="mb-5 text-xl font-bold text-neutral-900">Your medal</h2>

                <ol class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-4">
                    @foreach($steps as [$icon, $label, $done])
                        <li class="flex items-center gap-3 sm:flex-col sm:gap-2 sm:text-center">
                            <span @class([
                                'grid h-10 w-10 shrink-0 place-items-center rounded-full',
                                'bg-neutral-900 text-brand' => $done,
                                'bg-white text-neutral-400 ring-1 ring-neutral-300' => ! $done,
                            ])>
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icons[$icon] }}"/></svg>
                            </span>
                            <span @class(['text-sm', 'font-semibold text-neutral-900' => $done, 'text-neutral-600' => ! $done])>{{ $label }}<span class="sr-only">{{ $done ? ' (done)' : ' (not yet)' }}</span></span>
                        </li>
                    @endforeach
                </ol>

                <div class="grid grid-cols-1 gap-4 border-t border-neutral-200 pt-4 md:grid-cols-2">
                    <div class="min-w-0">
                        <h3 class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-neutral-500">Status</h3>
                        <p class="font-semibold text-neutral-900">{{ $medalHeading }}</p>
                        <p class="mt-1 text-sm text-neutral-600">{{ $medalText }}</p>
                        @if($derivedStatus === 'shipped')
                            @if($fulfillment?->courier)
                                <p class="mt-2 text-sm text-neutral-600">Courier: {{ $fulfillment->courier }}</p>
                            @endif
                            @if($fulfillment?->tracking_number)
                                <p class="mt-1 break-all font-mono text-sm text-neutral-700">Tracking #: {{ $fulfillment->tracking_number }}</p>
                            @endif
                        @endif
                    </div>

                    <div class="min-w-0">
                        <h3 class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-neutral-500">Shipping address</h3>
                        @if($addressLines !== [])
                            <address class="break-words text-sm not-italic leading-relaxed text-neutral-700">
                                @foreach($addressLines as $line)
                                    <span class="block">{{ $line }}</span>
                                @endforeach
                            </address>
                        @else
                            <p class="text-sm text-neutral-600">You add your address when you claim your medal.</p>
                        @endif
                    </div>
                </div>
            </x-ui.card>
            @endif

            {{-- Review --}}
            @if($isFinished)
                <x-ui.card>
                    <h2 class="mb-4 text-xl font-bold text-neutral-900">Your review</h2>

                    @if($review && $review->status === 'submitted')
                        <div>
                            <div class="mb-4 flex items-center gap-2">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-brand">
                                    <svg class="h-3.5 w-3.5 text-neutral-900" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </span>
                                <span class="text-sm font-bold text-neutral-900">Review submitted</span>
                                @if($review->submitted_at)
                                    <span class="text-xs text-neutral-500">· {{ $review->submitted_at->format('M j, Y') }}</span>
                                @endif
                            </div>

                            <div class="mb-4 flex flex-col gap-4 border-b border-neutral-100 pb-4 sm:flex-row sm:items-center sm:gap-6">
                                <div>
                                    <p class="mb-1 text-xs uppercase tracking-wider text-neutral-500">Puzzle Rating</p>
                                    <x-challenge.piece-rating label="Puzzle rating" :selected="(string) ($review->puzzle_rating ?? 0)" size="sm" />
                                </div>
                                <div>
                                    <p class="mb-1 text-xs uppercase tracking-wider text-neutral-500">Platform Rating</p>
                                    <x-challenge.piece-rating label="Platform rating" :selected="(string) ($review->platform_rating ?? 0)" size="sm" />
                                </div>
                                @if($review->is_public)
                                    <x-ui.badge class="sm:ml-auto">Public</x-ui.badge>
                                @endif
                            </div>

                            @if($review->title)
                                <h3 class="mb-2 font-display text-lg font-bold text-neutral-900">{{ $review->title }}</h3>
                            @endif
                            @if($review->body)
                                <p class="whitespace-pre-line break-words text-sm leading-relaxed text-neutral-700">{{ $review->body }}</p>
                            @else
                                <p class="text-sm italic text-neutral-500">No written feedback provided.</p>
                            @endif
                        </div>
                    @elseif($review && $review->status === 'pending')
                        <div
                            x-data="{
                                puzzleRating: {{ (int) ($puzzleRating ?? 0) }},
                                platformRating: {{ (int) ($platformRating ?? 0) }},
                                selectPuzzle(v) { this.puzzleRating = v; $wire.set('puzzleRating', v) },
                                selectPlatform(v) { this.platformRating = v; $wire.set('platformRating', v) },
                            }"
                            x-init="$wire.on('review-submitted', () => $wire.call('refreshReview'))"
                        >
                            <p class="mb-5 text-sm text-neutral-600">Tell us what you thought of <span class="font-bold">{{ $challenge->name }}</span>. Your feedback shapes future challenges and the CPC platform.</p>

                            <div class="mb-5">
                                <p class="mb-2 text-sm font-semibold text-neutral-700">How was this challenge?</p>
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <x-challenge.piece-rating label="Puzzle rating" selected="puzzleRating" on-pick="selectPuzzle" />
                                    <span class="text-xs text-neutral-500" x-text="puzzleRating === 5 ? 'Masterpiece' : puzzleRating === 4 ? 'Great' : puzzleRating === 3 ? 'Solid' : puzzleRating === 2 ? 'Meh' : puzzleRating === 1 ? 'Tough' : ''"></span>
                                </div>
                            </div>

                            <div class="mb-5">
                                <p class="mb-2 text-sm font-semibold text-neutral-700">And how is the overall CPC platform?</p>
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <x-challenge.piece-rating label="Platform rating" selected="platformRating" on-pick="selectPlatform" />
                                    <span class="text-xs text-neutral-500" x-text="platformRating === 5 ? 'Love it' : platformRating === 4 ? 'Great' : platformRating === 3 ? 'Good' : platformRating === 2 ? 'Okay' : platformRating === 1 ? 'Needs work' : ''"></span>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="review-title" class="mb-2 block text-sm font-semibold text-neutral-700">Headline <span class="font-normal text-neutral-500">(optional)</span></label>
                                <input
                                    id="review-title"
                                    type="text"
                                    wire:model="reviewTitle"
                                    maxlength="120"
                                    placeholder="A few words about your experience"
                                    class="input input-bordered w-full"
                                />
                            </div>

                            <div class="mb-5">
                                <label for="review-body" class="mb-2 block text-sm font-semibold text-neutral-700">Tell us more <span class="font-normal text-neutral-500">(optional)</span></label>
                                <textarea
                                    id="review-body"
                                    wire:model="reviewBody"
                                    rows="4"
                                    maxlength="2000"
                                    placeholder="What did you enjoy? What could be better? Any puzzle that stumped you?"
                                    class="textarea textarea-bordered w-full"
                                ></textarea>
                            </div>

                            <p class="mb-3 text-xs text-neutral-600">If your review is made public, it may be shown with your first name.</p>

                            <button type="button" wire:click="submitReview" wire:loading.attr="disabled" class="btn btn-outline gap-2">
                                <svg wire:loading.remove wire:target="submitReview" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <svg wire:loading wire:target="submitReview" class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                Submit review
                            </button>
                        </div>
                    @else
                        <p class="text-sm text-neutral-500">Complete the challenge to leave a review.</p>
                    @endif
                </x-ui.card>
            @endif

            {{-- Solve history, newest first --}}
            @if($showProgress)
                <x-ui.card>
                    <h2 class="mb-2 text-xl font-bold text-neutral-900">Solve history</h2>

                    @if($history->isEmpty())
                        <p class="text-sm text-neutral-600">No puzzles solved yet. Make your first move to start your history.</p>
                    @else
                        @foreach([$history->take(5), $history->slice(5)] as $group => $entries)
                            @continue($entries->isEmpty())

                            @if($group === 1)
                                <details class="border-t border-neutral-100" wire:ignore.self>
                                    <summary class="flex min-h-10 cursor-pointer items-center text-sm font-semibold text-neutral-900">Show {{ $entries->count() }} earlier</summary>
                            @endif

                            <ul class="divide-y divide-neutral-100">
                                @foreach($entries as $entry)
                                    <li class="flex items-center justify-between gap-3 py-2.5">
                                        <span class="truncate text-sm font-medium text-neutral-900">Puzzle {{ $entry['sequence'] > 0 ? $entry['sequence'] : '' }}</span>
                                        <time
                                            datetime="{{ $entry['solved_at']?->toIso8601String() }}"
                                            title="{{ $entry['solved_at']?->format('M j, Y · g:ia') }}"
                                            class="shrink-0 text-xs text-neutral-600"
                                        >
                                            {{ $entry['solved_at']?->diffForHumans() }}
                                        </time>
                                    </li>
                                @endforeach
                            </ul>

                            @if($group === 1)
                                </details>
                            @endif
                        @endforeach
                    @endif
                </x-ui.card>
            @endif
        </div>
    </div>
</div>
