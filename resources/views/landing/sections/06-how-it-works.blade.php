{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- SECTION 06: HOW IT WORKS — four step cards                         --}}
{{--                                                                    --}}
{{-- Large, tall screens: each card is position: sticky and stacks on   --}}
{{-- the one before it as the page scrolls (CSS only, see app.css).     --}}
{{-- Everywhere else the cards are in normal flow.                      --}}
{{-- No overflow-hidden here: it would break sticky.                    --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<section id="how-it-works" class="bg-white relative py-12 lg:py-20">

    {{-- Background patterns --}}
    <div class="absolute inset-0 bg-chess-pattern-brand-light-sm pointer-events-none" aria-hidden="true"></div>
    <div class="absolute inset-0 bg-radial-brand-tl pointer-events-none" aria-hidden="true"></div>
    <div class="absolute inset-0 bg-fade-edges-light pointer-events-none" aria-hidden="true"></div>

    @php
        $steps = [
            [
                'step' => '01',
                'icon' => '🎯',
                'title' => 'Choose Your Challenge',
                'short' => 'Pick a level and a set of puzzles that suits you.',
                'desc' => "Pick by difficulty (Beginner → Advanced) and tactical theme. Each challenge is a set of hand-curated puzzles from the Lichess database — filtered by rating, theme, and length.",
                'features' => [
                    ['♟', 'Choose your level: Beginner to Advanced'],
                    ['🎯', 'Tactical themes: forks, pins, endgames'],
                    ['📦', 'Get several challenges in one bundle'],
                ],
                'mockup' => 'series-picker',
            ],
            [
                'step' => '02',
                'icon' => '♟',
                'title' => 'Solve Every Puzzle',
                'short' => 'Play in your browser. Hints are free and solves are saved to your account.',
                'desc' => "Play directly in your browser. Any checkmate counts as the solution. Solved puzzles are saved to your account the moment you solve them — undo and reset freely, no penalties.",
                'features' => [
                    ['↩', 'Undo and reset without penalty'],
                    ['💡', 'Free hints when you need a nudge'],
                    ['🔎', 'Show the solution after a few wrong tries — it still counts'],
                    ['💾', 'Solved puzzles saved to your account'],
                ],
                'mockup' => 'puzzle-player',
            ],
            [
                'step' => '03',
                'icon' => '✦',
                'title' => 'Unlock Your Digital Sticker',
                'short' => 'Finish the last puzzle and the sticker joins your Hall of Fame.',
                'desc' => "The moment you finish the last puzzle, a unique sticker drops into your Hall of Fame — instantly. A permanent record of the challenge you finished.",
                'features' => [
                    ['⚡', 'Instant sticker unlock on completion'],
                    ['🖼', 'Hall of Fame collection grows with each challenge'],
                    ['📢', 'Share your achievement with friends'],
                ],
                'mockup' => 'hall-of-fame',
            ],
            [
                'step' => '04',
                'icon' => '🏅',
                'title' => 'Earn Your Physical Medal',
                'short' => 'Paid challenges only: claim your medal and we send it within Malaysia with tracking.',
                'desc' => "Paid challenges earn the physical medal: claim it in-app and it is sent from our warehouse within Malaysia with a tracking number. Medals are custom designed and kept in limited stock that we replenish. Free challenges earn the digital sticker only.",
                'features' => [
                    ['🌍', 'Paid challenges shipped within Malaysia'],
                    ['🏛', 'Custom-designed medals per paid challenge'],
                    ['📦', 'Tracking number emailed when shipped'],
                ],
                'mockup' => 'medal',
            ],
        ];
    @endphp

    <div class="relative z-10 text-center mb-8 lg:mb-12 max-w-2xl mx-auto px-4 sm:px-6">
        <span class="inline-block text-neutral-500 font-bold text-xs uppercase tracking-[0.2em] mb-3">How A Challenge Works</span>
        <h2 class="font-display text-3xl lg:text-5xl font-black text-neutral-900 mb-3">Four steps. One medal.</h2>
        <p class="text-neutral-500 sm:text-lg">From choosing your challenge to your reward — here's the journey.</p>
    </div>

    <ol class="how-stack relative z-10 mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
        @foreach($steps as $i => $step)
            <li class="how-card" style="--i: {{ $i }};">
                <div class="how-face bg-brand rounded-3xl p-5 sm:p-8 lg:p-10 shadow-warm-lg ring-2 ring-neutral-900">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-12 {{ $i % 2 === 1 ? 'lg:[direction:rtl]' : '' }}">
                        @include('landing.sections.partials.step-card-content', ['step' => $step, 'i' => $i])
                    </div>
                </div>
            </li>
        @endforeach
    </ol>
</section>
