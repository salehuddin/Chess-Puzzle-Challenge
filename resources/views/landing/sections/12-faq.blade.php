{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- SECTION 12: FAQ — single-column accordion with chartreuse chevron  --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<section id="faq" class="bg-white py-20 lg:py-28 relative overflow-hidden">

    <div class="absolute inset-0 bg-radial-brand-tl pointer-events-none" aria-hidden="true"></div>

    <div class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="reveal text-center mb-12">
            <span class="inline-block text-neutral-500 font-bold text-xs uppercase tracking-[0.2em] mb-3">Frequently Asked Questions</span>
            <h2 class="font-display text-4xl lg:text-5xl font-black text-neutral-900">You've got questions,<br>we've got answers.</h2>
        </div>

        @php
            $faqs = [
                ['q' => 'How do I solve a puzzle?',
                 'a' => "Just click-to-move on the interactive board. Pieces follow standard chess rules. Try a move — if it's wrong, you can undo freely without penalty. Stuck? Tap Hint and the piece to move will be highlighted."],
                ['q' => 'How long does a challenge take?',
                 'a' => "Challenge sizes vary — each challenge page shows its puzzle count. You solve at your own pace. No daily streaks, no penalties for taking a break."],
                ['q' => 'When can I start?',
                 'a' => "Any time after purchase. The moment your order is paid, your challenge unlocks and you can begin solving immediately — no waiting."],
                ['q' => 'Can I join multiple challenges at once?',
                 'a' => "Yes. You can have as many active challenges as you like. A bundle gives you multiple challenges in one purchase, with each medal shipping individually as you complete each challenge."],
                ['q' => 'What puzzle themes are included?',
                 'a' => "Puzzles cover a range of tactical themes — forks, pins, mating attacks, endgames, opening traps, back-rank mates, knight tactics, and quiet moves or zugzwang. Themes vary by challenge, and each puzzle shows its themes while you play."],
                ['q' => 'Can I solve puzzles out of order?',
                 'a' => "Depends on the challenge. Some are sequential (each puzzle unlocks the next), others let you solve in any order. The rule is shown on the challenge page."],
                ['q' => 'How does the visual hint work?',
                 'a' => "Tap the hint button and the piece you need to move gets highlighted on the board. We count how many hints you use (saved to your account) — but there's no penalty. The puzzle already knows the answer; we use the solution to highlight the piece, not a live engine."],
                ['q' => 'Do I need a Lichess account?',
                 'a' => "No. Our puzzles are sourced from the open Lichess puzzle database, but you don't need a Lichess account to play — just an account on our platform."],
                ['q' => 'Where do you ship?',
                 'a' => "Medals are sent from our warehouse within Malaysia, with a tracking number by email when yours ships."],
                ['q' => 'When will my medal arrive?',
                 'a' => "After you complete the challenge, you request your medal and we send it from our warehouse within Malaysia. Medals are custom designed and kept in limited stock that we replenish. You'll get a courier tracking number by email when yours ships."],
                ['q' => 'Is my progress saved?',
                 'a' => "Yes — solved puzzles are saved to your account, so you can close the tab or take a week off and carry on from where you got to. A half-finished puzzle is kept in your browser for up to a day, on that device only."],
            ];
        @endphp

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-start" x-data="{ open: 0 }">
            @foreach($faqs as $i => $faq)
                <div class="reveal border border-neutral-200 rounded-2xl overflow-hidden hover:border-brand/40 transition-colors"
                     style="--reveal-delay: {{ $i * 50 }}ms;">
                    <button
                        @click="open === {{ $i }} ? open = null : open = {{ $i }}"
                        :class="open === {{ $i }} ? 'bg-neutral-50' : 'bg-white'"
                        class="w-full text-left px-6 py-4 flex items-center justify-between gap-4 transition-colors"
                        :aria-expanded="open === {{ $i }}"
                    >
                        <span class="font-display font-bold text-neutral-900 text-base">{{ $faq['q'] }}</span>
                        <svg class="w-5 h-5 shrink-0 transition-transform duration-300 {{ $i === 0 ? '' : '' }}"
                             :class="open === {{ $i }} ? 'rotate-180 text-neutral-900' : 'text-neutral-600'"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div
                        x-show="open === {{ $i }}"
                        x-collapse
                        x-cloak
                    >
                        <p class="px-6 pb-4 text-neutral-600 text-sm leading-relaxed">{{ $faq['a'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
