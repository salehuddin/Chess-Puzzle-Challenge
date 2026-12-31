<x-slot name="title">Play {{ $challenge->name }} — Chess Puzzle Challenge</x-slot>

@push('vite')
    @vite(['resources/js/puzzle-player-page.js', 'resources/js/challenge-complete.js'])
@endpush

@php
    $orderedIds = array_values($orderedPuzzleIds ?? []);
    $currentIndex = array_search($currentPuzzleId, $orderedIds, true);
    $currentNumber = $currentIndex === false ? 0 : $currentIndex + 1;
    $percent = $totalPuzzles > 0 ? round($completedPuzzles / $totalPuzzles * 100) : 0;
    $mode = $navigationMode?->value ?? 'strict';
    $medal = $earnsMedal ?? false;
    $striped = 'bg-[image:repeating-linear-gradient(45deg,#404040_0_2px,#e5e5e5_2px_4px)]';
@endphp

<div
    x-data="puzzlePlayer()"
    @puzzle-loaded.window="onPuzzleLoaded()"
    @skip-denied.window="say('wrong', $event.detail.message)"
    data-puzzle-player
>
    <div class="sr-only" role="status" aria-live="polite" x-text="announcement"></div>

    {{-- ===================== Play screen ===================== --}}
    {{-- Stays on screen after the final solve until the player moves on. --}}
    <div wire:key="play-screen" x-show="!$wire.isComplete || holding" @if($isComplete) x-cloak @endif class="space-y-2 sm:space-y-3">

        <div class="flex items-center gap-2">
            <a href="{{ route('dashboard') }}" wire:navigate class="btn btn-ghost btn-square shrink-0" aria-label="Back to dashboard" title="Back to dashboard">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <h1 class="min-w-0 flex-1 truncate text-base font-display font-black text-neutral-900 sm:text-xl">{{ $challenge->name }}</h1>
            <p class="shrink-0 text-sm font-semibold text-neutral-600">Puzzle <span x-text="number">{{ $currentNumber }}</span> of {{ $totalPuzzles }}</p>
            @isset($enrollment)
                <a href="{{ route('enrollments.show', $enrollment) }}" wire:navigate class="btn btn-ghost shrink-0 px-2 sm:px-4">Status</a>
            @endisset
        </div>

        <div class="h-1.5 overflow-hidden rounded-full bg-neutral-200" role="progressbar" aria-label="Puzzles solved" aria-valuemin="0" aria-valuemax="{{ $totalPuzzles }}" aria-valuenow="{{ $completedPuzzles }}" aria-valuetext="{{ $completedPuzzles }} of {{ $totalPuzzles }} solved">
            <div class="h-full rounded-full bg-neutral-900" style="width: {{ $percent }}%"></div>
        </div>

        <div class="grid gap-2 sm:gap-3 lg:grid-cols-[auto_minmax(18rem,24rem)] lg:grid-rows-[auto_auto_1fr] lg:justify-center lg:gap-x-8">

            {{-- Task --}}
            <div class="min-h-14 lg:col-start-2 lg:row-start-1">
                @if($needsCleanup)
                    <p class="mb-2 rounded-lg border-l-4 border-brand bg-white px-3 py-2 text-sm text-neutral-700 ring-1 ring-neutral-900/10">
                        Some puzzles still need solving. You skipped {{ $skippedCount }}. Solve {{ $skippedCount === 1 ? 'it' : 'them' }} to finish the challenge{{ $medal ? ' and claim your medal' : ' and earn your sticker' }}.
                    </p>
                @endif

                <div x-show="dataError" x-cloak>
                    <h2 x-ref="errorHeading" tabindex="-1" class="text-xl font-bold text-neutral-900">Puzzle <span x-text="number"></span> couldn't be loaded</h2>
                    <p class="text-sm text-neutral-700">This puzzle has a problem on our side, so it won't count against you.</p>
                    <p class="text-xs text-neutral-500">Puzzle <span x-text="number"></span>: <span x-text="dataError"></span></p>
                    <p x-show="continueError" x-cloak class="mt-2 text-sm font-semibold text-error" role="alert" x-text="continueError"></p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button type="button" @click="continueBroken()" :disabled="continuing" class="btn btn-primary h-11">Continue to the next puzzle</button>
                        <button type="button" x-show="continueError && sessionExpired" x-cloak @click="logIn()" class="btn btn-outline h-11">Log in</button>
                        <a href="{{ route('dashboard') }}" wire:navigate class="btn btn-ghost h-11">Back to dashboard</a>
                    </div>
                </div>

                <div x-show="!dataError">
                    <h2 x-show="!solved" x-ref="heading" tabindex="-1" data-theme-focus class="flex items-center gap-2 text-lg font-bold text-neutral-900 sm:text-xl">
                        <span class="h-4 w-4 shrink-0 rounded-full ring-1 ring-neutral-900" :class="playerColor === 'w' ? 'bg-white' : 'bg-neutral-900'" aria-hidden="true"></span>
                        <span x-text="`Find the best move for ${playerColor === 'w' ? 'White' : 'Black'}`">Find the best move</span>
                    </h2>
                    <h2 x-show="solved" x-cloak tabindex="-1" data-theme-focus class="flex items-center gap-2 text-lg font-bold text-neutral-900 sm:text-xl">
                        <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand" aria-hidden="true">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        </span>
                        <span x-text="helpUsed ? 'Solved with help' : 'Solved'">Solved</span>
                    </h2>

                    {{-- The position in words. Not a live region: moves are announced on their own. --}}
                    <div class="sr-only">
                        <h3>Pieces on the board</h3>
                        <h4>White</h4>
                        <ul aria-label="White pieces">
                            <template x-for="piece in position.white" :key="piece"><li x-text="piece"></li></template>
                        </ul>
                        <h4>Black</h4>
                        <ul aria-label="Black pieces">
                            <template x-for="piece in position.black" :key="piece"><li x-text="piece"></li></template>
                        </ul>
                    </div>

                    <div class="min-h-6 text-sm sm:text-base">
                        <p x-show="!solved && message" x-cloak class="flex items-center gap-1.5 font-semibold" :class="messageType === 'wrong' ? 'text-error' : 'text-neutral-900'">
                            <svg x-show="messageType === 'correct'" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                            <svg x-show="messageType === 'wrong'" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span x-text="message"></span>
                        </p>
                        <p x-show="!solved && !message && opponentMove" x-cloak class="text-neutral-600">
                            <span x-text="playerColor === 'w' ? 'Black' : 'White'"></span> played <span class="font-mono font-bold text-neutral-900" x-text="opponentMove"></span>
                        </p>
                        <ul x-show="solved && themes.length" x-cloak class="mt-2 flex flex-wrap gap-1.5" aria-label="Themes">
                            <template x-for="theme in themes" :key="theme">
                                <li class="rounded-full bg-base-200 px-2.5 py-0.5 text-xs font-medium text-neutral-800" x-text="theme.replace(/[-_]+/g, ' ').replace(/([a-z])([A-Z0-9])/g, '$1 $2').toLowerCase().replace(/^./, (c) => c.toUpperCase())"></li>
                            </template>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Board --}}
            <div x-show="!dataError" class="mx-auto w-full max-w-[max(16rem,calc(100dvh-17rem))] lg:col-start-1 lg:row-span-3 lg:row-start-1 lg:w-[max(18rem,min(calc(100dvh-9.5rem),calc(100vw-28rem-4rem),46rem))] lg:max-w-none">
                <div class="aspect-square overflow-hidden rounded-lg shadow-warm-lg" :class="shake && 'board-shake'">
                    <div x-ref="board" wire:ignore class="aspect-square w-full"></div>
                </div>

                {{-- Shown by theme-picker.js when no piece set could be loaded. --}}
                <div data-board-theme-error hidden wire:ignore role="alert" class="mt-2 rounded-xl bg-white p-3 text-sm text-neutral-700 ring-1 ring-neutral-900/10">
                    <p>The chess pieces couldn't load. Check your connection, then try again.</p>
                    <button type="button" data-board-theme-retry class="btn btn-primary mt-2 h-11">Try again</button>
                </div>
            </div>

            {{-- Actions --}}
            <div class="space-y-2 lg:col-start-2 lg:row-start-2" x-show="!dataError">
                <div x-show="!solved" class="flex flex-wrap gap-2">
                    <button type="button" @click="hint()" :disabled="busy" class="btn btn-primary h-11 flex-[2_1_8rem]">
                        <span x-text="hintLevel === 1 ? 'Show the target' : 'Hint'">Hint</span>
                    </button>
                    <button type="button" @click="undo()" :disabled="busy || !canUndo" class="btn btn-outline h-11 flex-1">Undo</button>
                    <button type="button" @click="reset()" :disabled="busy" class="btn btn-outline h-11 flex-1">Reset</button>
                </div>

                <div x-show="!solved" class="flex flex-wrap gap-2">
                    <button type="button" @click="showTyped = !showTyped; showTyped && $nextTick(() => $refs.typed.focus())" :aria-expanded="showTyped.toString()" aria-controls="typed-move" class="btn btn-ghost h-10 flex-1 whitespace-nowrap border border-neutral-200">Type a move</button>
                    @if($navigationMode?->allowsSkip() && ! $needsCleanup)
                        <button type="button" @click="skip()" @disabled(($skipTokensRemaining ?? 0) <= 0) :disabled="busy || {{ ($skipTokensRemaining ?? 0) <= 0 ? 'true' : 'false' }}" class="btn btn-ghost h-10 flex-1 whitespace-nowrap border border-neutral-200" title="{{ ($skipTokensRemaining ?? 0) <= 0 ? 'No skips left' : 'Come back to this puzzle later' }}">
                            Skip ({{ $skipTokensRemaining ?? 0 }} of {{ $skipTokensTotal }} left)
                        </button>
                    @endif
                    <button type="button" x-show="wrongCount >= revealAfter" x-cloak @click="showSolution()" :disabled="busy" class="btn btn-outline h-10 flex-1 whitespace-nowrap">Show solution</button>
                </div>

                <form id="typed-move" x-show="showTyped && !solved" x-cloak @submit.prevent="submitTyped()" class="space-y-1">
                    <label for="typed-move-input" class="block text-sm font-semibold text-neutral-700">Your move, like Nf3 or g1f3</label>
                    <div class="flex gap-2">
                        <input id="typed-move-input" x-ref="typed" x-model="typed" type="text" autocomplete="off" autocapitalize="off" spellcheck="false" class="input input-bordered min-w-0 flex-1" />
                        <button type="submit" :disabled="busy" class="btn btn-outline">Play move</button>
                    </div>
                </form>

                <div x-show="solved" x-cloak class="space-y-3 pt-2">
                    <p x-show="saveStatus === 'saving'" class="text-sm text-neutral-600">Saving your solve...</p>
                    <div x-show="saveStatus === 'failed'" class="space-y-2">
                        <p class="text-sm font-semibold text-error" x-show="!sessionExpired">Couldn't save. Check your connection.</p>
                        <button type="button" x-show="!sessionExpired" @click="retrySave()" class="btn btn-primary h-11 w-full">Try again</button>
                        <p class="text-sm font-semibold text-error" x-show="sessionExpired && !loginTried">You've been signed out. Log in to save this solve.</p>
                        <button type="button" x-show="sessionExpired && !loginTried" @click="logIn()" class="btn btn-primary h-11 w-full">Log in</button>
                        <p class="text-sm font-semibold text-error" x-show="sessionExpired && loginTried">Still couldn't save after logging in. This account can't save to this challenge. Your solve is kept on this device.</p>
                        <a href="{{ route('dashboard') }}" x-show="sessionExpired && loginTried" class="btn btn-primary h-11 w-full">Back to dashboard</a>
                    </div>
                    <div x-show="saveStatus !== 'failed'" class="flex gap-2">
                        <button type="button" @click="advance()" :disabled="saveStatus !== 'saved'" class="btn btn-primary h-11 flex-[2]">
                            <span x-text="$wire.isComplete ? 'See your results' : 'Next puzzle'">Next puzzle</span>
                        </button>
                        <button type="button" x-show="!stayed" @click="stay()" class="btn btn-outline h-11 flex-1">Stay here</button>
                    </div>
                </div>

                {{-- Collapsed by default, so the board keeps its size on small screens. --}}
                <x-board-theme-picker class="pt-1" />
            </div>

            {{-- All puzzles, history and credits --}}
            <div x-data="{ open: @entangle('showHistory') }" class="min-w-0 space-y-2 lg:col-start-2 lg:row-start-3 lg:self-start">
                <div class="rounded-2xl bg-white ring-1 ring-neutral-900/10">
                    <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-controls="all-puzzles" class="flex min-h-10 w-full items-center justify-between gap-2 px-4 py-2 text-left text-sm font-bold text-neutral-900">
                        <span>All puzzles</span>
                        <span class="flex items-center gap-2 font-normal text-neutral-600">
                            {{ $completedPuzzles }} of {{ $totalPuzzles }} solved
                            <svg class="h-4 w-4 transition-transform motion-reduce:transition-none" :class="open && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </span>
                    </button>

                    <div id="all-puzzles" x-show="open" x-cloak class="space-y-3 border-t border-neutral-200 p-4">
                        <ul class="grid grid-cols-[repeat(auto-fill,minmax(1.75rem,1fr))] gap-1">
                            @foreach($orderedIds as $index => $puzzleId)
                                @php
                                    $solved = in_array($puzzleId, $solvedPuzzleIds);
                                    $skipped = in_array($puzzleId, $skippedUnsolvedPuzzleIds);
                                    $helped = in_array($puzzleId, $solvedWithHelpPuzzleIds);
                                    $clickable = $mode === 'free' && ! $solved;
                                    $state = $solved ? ($helped ? 'solved with help' : 'solved') : ($skipped ? 'skipped' : 'not solved');
                                @endphp
                                <li wire:key="grid-{{ $puzzleId }}">
                                    <button
                                        type="button"
                                        @if($clickable) @click="puzzleId === {{ $puzzleId }} || select({{ $puzzleId }})" @else disabled @endif
                                        :class="puzzleId === {{ $puzzleId }} && 'ring-2 ring-neutral-900 ring-offset-1'"
                                        :aria-current="puzzleId === {{ $puzzleId }} ? 'step' : false"
                                        aria-label="Puzzle {{ $index + 1 }}, {{ $state }}"
                                        title="Puzzle {{ $index + 1 }}, {{ $state }}"
                                        class="grid h-7 w-full min-w-6 place-items-center rounded border text-xs font-semibold text-neutral-900 {{ $clickable ? 'cursor-pointer' : 'cursor-default' }} {{ $solved ? ($helped ? 'border-neutral-900/20 bg-brand/40' : 'border-transparent bg-brand') : ($skipped ? 'border-neutral-600 '.$striped : 'border-neutral-300 bg-base-200') }}"
                                    ><span class="rounded-sm px-0.5 {{ $skipped && ! $solved ? 'bg-white' : '' }}">{{ $index + 1 }}</span></button>
                                </li>
                            @endforeach
                        </ul>

                        <div class="flex flex-wrap gap-3 text-xs text-neutral-600">
                            <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm bg-brand"></span>Solved</span>
                            <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm border border-neutral-900/20 bg-brand/40"></span>With help</span>
                            @if($navigationMode?->allowsSkip())
                                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm border border-neutral-600 {{ $striped }}"></span>Skipped (striped)</span>
                            @endif
                            <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm border border-neutral-300 bg-base-200"></span>Remaining</span>
                        </div>

                        <div>
                            <h3 class="mb-1 text-xs font-bold uppercase tracking-[0.2em] text-neutral-500">Solve history</h3>
                            @if(empty($challengeProgress))
                                <p class="text-sm text-neutral-500">Nothing solved yet.</p>
                            @else
                                <ul class="max-h-60 divide-y divide-neutral-100 overflow-y-auto">
                                    @foreach($challengeProgress as $entry)
                                        <li class="flex items-center justify-between gap-3 py-2 text-sm">
                                            <span class="font-medium text-neutral-800">Puzzle {{ $entry['sequence'] > 0 ? $entry['sequence'] : '' }}</span>
                                            <time datetime="{{ $entry['solved_at']?->toIso8601String() }}" title="{{ $entry['solved_at']?->format('M j, Y · g:ia') }}" class="text-xs text-neutral-500">{{ $entry['solved_at']?->diffForHumans() }}</time>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        @if($challenge->isAvailable())
                            <a href="{{ $challenge->publicUrl() }}" wire:navigate class="inline-flex min-h-6 items-center text-sm text-neutral-700 underline underline-offset-4 hover:text-neutral-900">View challenge page</a>
                        @endif
                    </div>
                </div>

                {{-- theme-picker.js rewrites the name and licence to match the piece set on screen.
                     wire:ignore: Livewire's morph would otherwise restore the server text after a solve. --}}
                <p class="text-xs text-neutral-500" data-board-theme-credit wire:ignore>
                    Chess pieces: <span data-credit-name>Cburnett and Rfc1394</span>,
                    <a data-credit-license href="https://creativecommons.org/licenses/by-sa/3.0/" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-6 items-center underline underline-offset-2">CC BY-SA 3.0</a>, modified.
                    <a href="{{ asset('third-party-notices.txt') }}" target="_blank" rel="noopener" class="inline-flex min-h-6 items-center underline underline-offset-2">Third-party notices</a>
                </p>
            </div>
        </div>
    </div>

    {{-- ===================== Challenge complete ===================== --}}
    @if($isComplete)
        <div wire:key="complete-screen" x-show="!holding" class="mx-auto max-w-3xl">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-2xl font-display font-black text-neutral-900 sm:text-3xl">{{ $challenge->name }}</h1>
            <div class="flex gap-1">
                <a href="{{ route('dashboard') }}" wire:navigate class="btn btn-ghost">Dashboard</a>
                @isset($enrollment)
                    <a href="{{ route('enrollments.show', $enrollment) }}" wire:navigate class="btn btn-ghost">Status</a>
                @endisset
            </div>
        </div>
        @php
            $isPublic = (bool) auth()->user()?->isPubliclyViewable();
            $shareUrl = $isPublic
                ? route('profile.show', auth()->user())
                : $challenge->publicUrl();
            $shareText = rawurlencode("I just solved all {$totalPuzzles} puzzles in {$challenge->name} at ChessPuzzleChallenge.com");
            $shareLink = rawurlencode($shareUrl);
        @endphp

        <div
            x-data="challengeComplete()"
            class="space-y-6 text-center"
        >
            {{-- 1. Congratulations --}}
            <x-ui.card class="reveal-scale reveal-visible py-10!">
                <div class="mx-auto mb-6 grid h-20 w-20 place-items-center rounded-2xl bg-brand text-neutral-900">
                    <svg class="h-12 w-12" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 4h-3V3a1 1 0 00-1-1H7a1 1 0 00-1 1v1H3a1 1 0 00-1 1v3c0 4.31 3.14 7.92 7.28 8.82l-.4 3.18H6a1 1 0 00-1 1v2a1 1 0 001 1h12a1 1 0 001-1v-2a1 1 0 00-1-1h-2.88l-.4-3.18C18.86 15.92 22 12.31 22 8V5a1 1 0 00-1-1zM4 8V6h2v6.83C4.85 11.53 4 9.87 4 8zm16 0c0 1.87-.85 3.53-2 4.83V6h2v2z"/></svg>
                </div>

                <x-ui.level-badge :challenge="$challenge" class="mb-4" />

                <h2 class="text-3xl sm:text-4xl font-display font-black text-neutral-900 mb-3">Challenge complete!</h2>
                <p class="text-neutral-700 max-w-lg mx-auto">You solved all {{ $totalPuzzles }} puzzles. Your new sticker is in your Hall of Fame.</p>

                {{-- Solve breakdown (only shown when there are with-help or skipped puzzles) --}}
                @if($solvedWithHelpCount > 0 || $skippedCount > 0)
                    <p class="mt-4 text-xs text-neutral-600">
                        @if($solvedWithHelpCount > 0)<span class="inline-flex items-center gap-1.5"><span class="inline-block w-2.5 h-2.5 rounded-sm bg-brand/50"></span>{{ $solvedWithHelpCount }} solved with help</span>@endif
                        @if($solvedWithHelpCount > 0 && $skippedCount > 0) · @endif
                        @if($skippedCount > 0)<span>{{ $skippedCount }} skipped (solved later)</span>@endif
                    </p>
                @endif
            </x-ui.card>

            {{-- 2. Primary action --}}
            @if($medalRequestPending)
                <x-ui.card class="border-l-4 border-brand">
                    <h3 class="text-xl font-display font-bold text-neutral-900">Claim your physical medal</h3>
                    <p class="text-sm text-neutral-600 mt-1">Confirm your shipping address and request your medal, or do it later from your dashboard.</p>
                    <div class="mt-5 flex flex-col sm:flex-row justify-center gap-3">
                        <a href="{{ route('medal-request', $enrollment) }}" class="btn btn-primary" wire:navigate>Request my medal</a>
                        <a href="{{ route('dashboard') }}" class="btn btn-ghost" wire:navigate>View dashboard</a>
                    </div>
                </x-ui.card>
            @else
                <div class="flex flex-col sm:flex-row justify-center gap-3">
                    <a href="{{ route('challenges.index') }}" class="btn btn-primary" wire:navigate>Next challenge</a>
                    <a href="{{ route('dashboard') }}" class="btn btn-outline" wire:navigate>View dashboard</a>
                </div>
            @endif

            {{-- 3. Rating --}}
            @if($reviewPending)
                {{-- Rating CTA (only when review pending and not yet submitted) --}}
                <x-ui.card x-show="!reviewSubmitted" x-cloak>
                    <h3 class="text-2xl font-display font-bold text-neutral-900 mb-2">What did you think of this challenge?</h3>
                    <p class="text-sm text-neutral-600 mb-6">Tap a chess piece — pawn to queen — to share your verdict.</p>

                    <div class="flex justify-center mb-6">
                        <x-challenge.piece-rating
                            label="Puzzle rating"
                            selected="selectedPuzzleRating"
                            on-pick="selectPuzzleRating"
                            size="lg"
                        />
                    </div>

                    {{-- Reveal Review Card --}}
                    <div
                        x-ref="reviewCard"
                        x-show="showReviewCard"
                        x-cloak
                        x-transition:enter="transition ease-out duration-500"
                        x-transition:enter-start="opacity-0 translate-y-6"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="max-w-xl mx-auto mt-8 border-t border-neutral-200 pt-6 text-left"
                    >
                        <h4 class="text-xl font-display font-black text-neutral-900 mb-1">Leave a review</h4>
                        <p class="text-sm text-neutral-600 mb-6">Your feedback shapes future challenges and the CPC platform.</p>

                        {{-- Puzzle rating (persisted) --}}
                        <div class="mb-6">
                            <p class="block text-sm font-semibold text-neutral-700 mb-2">How was <span class="font-bold">{{ $challenge->name }}</span>?</p>
                            <div class="flex items-center justify-between gap-3">
                                <x-challenge.piece-rating
                                    label="Puzzle rating"
                                    selected="selectedPuzzleRating"
                                    on-pick="selectPuzzleRating"
                                />
                                <span class="text-xs text-neutral-500" x-text="selectedPuzzleRating === 5 ? 'Masterpiece' : selectedPuzzleRating === 4 ? 'Great' : selectedPuzzleRating === 3 ? 'Solid' : selectedPuzzleRating === 2 ? 'Meh' : selectedPuzzleRating === 1 ? 'Tough' : ''"></span>
                            </div>
                        </div>

                        {{-- Platform rating --}}
                        <div class="mb-6">
                            <p class="block text-sm font-semibold text-neutral-700 mb-2">And how is the overall CPC platform?</p>
                            <div class="flex items-center justify-between gap-3">
                                <x-challenge.piece-rating
                                    label="Platform rating"
                                    selected="selectedPlatformRating"
                                    on-pick="selectPlatformRating"
                                />
                                <span class="text-xs text-neutral-500" x-text="selectedPlatformRating === 5 ? 'Love it' : selectedPlatformRating === 4 ? 'Great' : selectedPlatformRating === 3 ? 'Good' : selectedPlatformRating === 2 ? 'Okay' : selectedPlatformRating === 1 ? 'Needs work' : ''"></span>
                            </div>
                        </div>

                        {{-- Title (optional) --}}
                        <div class="mb-4">
                            <label for="completion-review-title" class="block text-sm font-semibold text-neutral-700 mb-2">Headline <span class="text-neutral-500 font-normal">(optional)</span></label>
                            <input
                                id="completion-review-title"
                                type="text"
                                wire:model="reviewTitle"
                                maxlength="120"
                                placeholder="A few words about your experience"
                                class="input input-bordered w-full"
                            />
                        </div>

                        {{-- Feedback (optional) --}}
                        <div class="mb-6">
                            <label for="completion-review-body" class="block text-sm font-semibold text-neutral-700 mb-2">Tell us more <span class="text-neutral-500 font-normal">(optional)</span></label>
                            <textarea
                                id="completion-review-body"
                                wire:model="reviewBody"
                                rows="4"
                                maxlength="2000"
                                placeholder="What did you enjoy? What could be better? Any puzzle that stumped you?"
                                class="textarea textarea-bordered w-full"
                            ></textarea>
                        </div>

                        <p class="mb-3 text-center text-xs text-neutral-600">If your review is made public, it may be shown with your first name.</p>
                        <button
                            type="button"
                            @click="submitReview()"
                            :disabled="selectedPuzzleRating === 0 || selectedPlatformRating === 0"
                            class="btn btn-outline btn-block gap-2"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            Submit review
                        </button>
                    </div>
                </x-ui.card>
            @endif

                {{-- Thank-you state after submit --}}
                <div
                    x-show="reviewSubmitted"
                    x-cloak
                    x-transition:enter="transition ease-out duration-500"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    class="rounded-2xl bg-white p-6 ring-1 ring-neutral-900/10"
                >
                    <div class="w-14 h-14 mx-auto bg-brand rounded-full flex items-center justify-center mb-3">
                        <svg class="w-7 h-7 text-neutral-900" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <h4 class="text-xl font-display font-black text-neutral-900 mb-1">Thanks for your review!</h4>
                    <p class="text-sm text-neutral-600">Your feedback helps us curate better puzzles and improve CPC.</p>
                </div>

            {{-- 4. Sharing --}}
            @if(! $reviewPending)
                <x-ui.card>
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-neutral-500 mb-3">Share your win</p>
                        <div class="flex flex-wrap justify-center gap-2">
                            <button type="button" @click="copyShareLink(@js($shareUrl))" class="btn btn-outline btn-sm gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 015.656 0l1.414 1.414a4 4 0 010 5.656l-3 3a4 4 0 01-5.656 0M10.172 13.828a4 4 0 01-5.656 0L3.1 12.414a4 4 0 010-5.656l3-3a4 4 0 015.656 0"/></svg>
                                Copy link
                            </button>
                            <a href="https://twitter.com/intent/tweet?text={{ $shareText }}&url={{ $shareLink }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm gap-2">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231 5.45-6.231zm-1.161 17.52h1.833L7.084 4.126H5.117L17.083 19.77z"/></svg>
                                X
                            </a>
                            <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareLink }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm gap-2">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 011.141.195v3.325a8.623 8.623 0 00-.653-.036 26.805 26.805 0 00-.733-.009c-.307 0-.601.015-.903.048-.497.05-.898.17-1.181.395-.281.224-.481.505-.586.851-.116.342-.191.819-.191 1.406v1.285h2.953l-.672 3.667h-2.281v7.98z"/></svg>
                                Facebook
                            </a>
                            <a href="https://wa.me/?text={{ $shareText }}%20{{ $shareLink }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm gap-2">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                                WhatsApp
                            </a>
                        </div>

                    @if($isPublic)
                        <a href="{{ $shareUrl }}" class="mt-4 inline-flex min-h-6 items-center text-sm text-neutral-700 underline underline-offset-4 hover:text-neutral-900">View your public profile</a>
                    @endif
                </x-ui.card>
            @endif
        </div>
        </div>
    @endif
</div>
