{{-- Hero: the medal message and a real puzzle anyone can try (resources/js/home-puzzle.js). --}}
@php
    $puzzles = config('home_puzzles.puzzles');
    $medalPhoto = config('home_puzzles.medal_photo');
    [$nextUrl, $nextLabel] = match (true) {
        $freeChallenge !== null => [url('/challenges/'.$freeChallenge->slug), 'Start a free challenge'],
        $hasChallenges => [url('/challenges'), 'Browse challenges'],
        default => ['#how-it-works', 'See how it works'],
    };
@endphp

<section class="relative overflow-hidden bg-white pt-8 pb-12 sm:pt-12 lg:py-14">

    <div class="absolute inset-0 pointer-events-none bg-cover bg-center opacity-[0.08]" aria-hidden="true"
         style="background-image: url('{{ asset('images/home-hero-bg-01.webp') }}');"></div>
    <div class="absolute inset-0 bg-dot-pattern-dark pointer-events-none" aria-hidden="true"></div>
    <div class="absolute -top-32 -right-32 w-[28rem] h-[28rem] rounded-full bg-brand/10 blur-[100px] pointer-events-none" aria-hidden="true"></div>

    <div class="relative mx-auto grid max-w-7xl grid-cols-1 gap-x-16 gap-y-6 px-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,26rem)] lg:grid-rows-[1fr_auto_auto_1fr] lg:px-8">

        <div class="lg:col-start-1 lg:row-start-2">
            <h1 class="hero-move font-display text-4xl sm:text-5xl xl:text-6xl font-black text-neutral-900 leading-[1.08] tracking-tight mb-4">
                Solve the challenge.<br>
                Earn a
                <span class="relative inline-block whitespace-nowrap">
                    <span class="relative z-10">Real Medal.</span>
                    <span class="absolute inset-x-0 bottom-1 h-2.5 bg-brand"></span>
                </span>
            </h1>

            <p class="hero-in [--enter-delay:80ms] text-base lg:text-lg text-neutral-600 leading-relaxed max-w-lg">
                Finish a paid challenge and earn a <strong class="text-neutral-900">custom-designed physical medal</strong>, sent from our warehouse within Malaysia, plus a digital sticker. Free challenges earn the sticker.
            </p>

            @if ($medalPhoto)
                <img src="{{ asset($medalPhoto) }}" alt="A challenge medal" class="mt-6 h-32 w-32 rounded-2xl object-cover" width="128" height="128">
            @endif
        </div>

        {{-- The puzzle --}}
        <div id="puzzle" data-home-puzzle data-puzzles="{{ json_encode($puzzles) }}"
             class="hero-in [--enter-delay:120ms] mx-auto w-full max-w-[26rem] scroll-mt-20 lg:col-start-2 lg:row-start-1 lg:row-span-4 lg:self-center">
            <div class="mb-2 min-h-12">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-neutral-500">Try it <span aria-hidden="true">·</span> <span data-hp="counter">Puzzle 1 of {{ count($puzzles) }}</span></p>
                <p data-hp="task" tabindex="-1" class="font-display text-lg font-bold leading-snug text-neutral-900">No account needed</p>
            </div>

            {{-- The square is reserved before the board loads, so nothing shifts. --}}
            <div data-hp="frame" class="relative aspect-square w-full overflow-hidden rounded-lg bg-neutral-100 shadow-warm-lg">
                <p data-hp="failed" hidden class="absolute inset-0 grid place-items-center p-6 text-center text-neutral-600">The puzzle couldn't load. Refresh the page to try again.</p>
                <noscript><p class="absolute inset-0 grid place-items-center p-6 text-center text-neutral-600">Turn on JavaScript to try this puzzle.</p></noscript>
                <div data-hp="board" class="relative aspect-square w-full"></div>
            </div>

            {{-- Shown by theme-picker.js when no piece set could be loaded. --}}
            <div data-board-theme-error hidden role="alert" class="mt-2 rounded-xl bg-white p-3 text-sm text-neutral-700 ring-1 ring-neutral-900/10">
                <p>The chess pieces couldn't load. Check your connection, then try again.</p>
                <button type="button" data-board-theme-retry class="btn btn-primary mt-2 h-11">Try again</button>
            </div>

            <p data-hp="pieces" class="sr-only"></p>

            <div data-hp="area" class="min-h-38">
                <p data-hp="message" aria-live="polite" class="my-1 flex min-h-12 items-center rounded-lg text-sm font-semibold text-neutral-700 data-[type=solved]:justify-center data-[type=solved]:bg-brand data-[type=solved]:text-lg data-[type=solved]:font-black data-[type=solved]:text-neutral-900 data-[type=solved]:before:mr-2 data-[type=solved]:before:content-['✓'] data-[type=wrong]:text-error"></p>

                <div data-hp="controls" hidden>
                    <div data-hp="actions" class="space-y-2">
                        <div class="flex flex-wrap gap-2">
                            <button type="button" data-hp="hint" class="btn btn-primary h-11 flex-1">Hint</button>
                            <button type="button" data-hp="reset" class="btn btn-outline h-11 flex-1">Reset</button>
                            <button type="button" data-hp="type-toggle" aria-expanded="false" aria-controls="home-typed-move" class="btn btn-ghost h-11 flex-1 whitespace-nowrap border border-neutral-200">Type a move</button>
                        </div>
                        <button type="button" data-hp="solution" hidden class="btn btn-outline h-11 w-full">Show solution</button>
                        <form id="home-typed-move" data-hp="form" hidden class="space-y-1">
                            <label for="home-typed-input" class="block text-sm font-semibold text-neutral-700">Your move, like Nf3 or g1f3</label>
                            <div class="flex gap-2">
                                <input id="home-typed-input" data-hp="input" type="text" autocomplete="off" autocapitalize="off" spellcheck="false" class="input input-bordered min-w-0 flex-1">
                                <button type="submit" data-hp="submit" class="btn btn-outline">Play move</button>
                            </div>
                        </form>
                    </div>

                    <div data-hp="success" hidden class="space-y-2">
                        <a href="{{ $nextUrl }}" data-hp="next-step" class="btn btn-primary h-11 w-full">{{ $nextLabel }}</a>
                        <div class="flex gap-2">
                            <button type="button" data-hp="next" class="btn btn-outline h-11 flex-1">Next puzzle</button>
                            <button type="button" data-hp="again" class="btn btn-ghost h-11 flex-1 border border-neutral-200">Try again</button>
                        </div>
                    </div>
                </div>
            </div>

            <x-board-theme-picker class="mt-3" />

            {{-- theme-picker.js rewrites the name and licence to match the piece set on screen. --}}
            <p class="mt-2 text-xs text-neutral-500" data-board-theme-credit wire:ignore>
                Puzzles from <a href="https://lichess.org" target="_blank" rel="noopener" class="inline-flex min-h-6 items-center underline underline-offset-2">Lichess</a>.
                Chess pieces: <span data-credit-name>Cburnett and Rfc1394</span>,
                <a data-credit-license href="https://creativecommons.org/licenses/by-sa/3.0/" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-6 items-center underline underline-offset-2">CC BY-SA 3.0</a>, modified.
                <a href="{{ asset('third-party-notices.txt') }}" target="_blank" rel="noopener" class="inline-flex min-h-6 items-center underline underline-offset-2">Third-party notices</a>
            </p>
        </div>

        <div class="hero-in [--enter-delay:200ms] flex flex-wrap gap-3 lg:col-start-1 lg:row-start-3">
            @if ($hasChallenges)
                <a href="{{ url('/challenges') }}" id="btn-hero-browse" class="btn btn-primary flex-1 sm:flex-none">Browse challenges</a>
            @endif
            <a href="#how-it-works" id="btn-hero-how" class="btn btn-outline flex-1 sm:flex-none">How it works</a>
        </div>
    </div>
</section>
