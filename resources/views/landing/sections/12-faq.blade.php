{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- SECTION 12: FAQ — single-column accordion with chartreuse chevron  --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<section id="faq" class="bg-white py-12 lg:py-20 relative overflow-hidden">

    <div class="absolute inset-0 bg-radial-brand-tl pointer-events-none" aria-hidden="true"></div>

    <div class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="reveal text-center mb-8 lg:mb-12">
            <span class="inline-block text-neutral-500 font-bold text-xs uppercase tracking-[0.2em] mb-3">Frequently Asked Questions</span>
            <h2 class="font-display text-3xl lg:text-5xl font-black text-neutral-900">You've got questions,<br>we've got answers.</h2>
        </div>

        @php
            $faqs = [
                ['q' => 'How do I solve a puzzle?',
                 'a' => "Play moves on the interactive board. Any checkmate counts as the solution, even if it is not the stored move. A wrong move costs nothing. It does not tell you which piece or square was right. Stuck? Hints are free, and after several wrong tries (3 unless the challenge sets another number) you can show the solution in every challenge — it still counts as solved."],
                ['q' => 'When can I start?',
                 'a' => ($hasChallenges ? '' : "Our first challenge isn't out yet; you can try the puzzles on this page now. ")
                     .($paymentsOpen
                         ? 'Free challenges unlock at once with an account, and a paid challenge unlocks as soon as your order is paid.'
                         : "Free challenges unlock at once with an account. Paid challenges aren't open yet, so there is nothing to pay for now.")],
                ['q' => 'What do I get when I finish?',
                 'a' => 'Every challenge you finish adds a digital sticker to your Hall of Fame. Paid challenges also earn a physical medal, which is custom designed and kept in limited stock that we replenish. Free challenges earn the sticker only.'],
                ['q' => 'Where do you ship, and when will my medal arrive?',
                 'a' => "Medals are sent from our warehouse within Malaysia only. After you complete a paid challenge, you request your medal, and you'll get a courier tracking number by email when yours ships."],
                ['q' => 'Is my progress saved?',
                 'a' => 'Yes. In a challenge, a solved puzzle is saved to your account at once, so you can close the tab and carry on later. The puzzles at the top of this page are just for trying and are not saved.'],
                ['q' => 'Do I need a Lichess account?',
                 'a' => "No. Our puzzles come from the open Lichess puzzle database, but you don't need a Lichess account to play — just an account here to join a challenge."],
            ];
        @endphp

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-start" x-data="{ open: 0 }">
            @foreach($faqs as $i => $faq)
                <div class="reveal border border-neutral-200 rounded-2xl overflow-hidden hover:border-brand/40 transition-colors"
                     style="--reveal-delay: {{ min($i * 50, 240) }}ms;">
                    <button
                        @click="open === {{ $i }} ? open = null : open = {{ $i }}"
                        :class="open === {{ $i }} ? 'bg-neutral-50' : 'bg-white'"
                        class="w-full text-left px-6 py-4 flex items-center justify-between gap-4 transition-colors"
                        :aria-expanded="open === {{ $i }}"
                    >
                        <span class="font-display font-bold text-neutral-900 text-base">{{ $faq['q'] }}</span>
                        <svg class="w-5 h-5 shrink-0 transition-transform duration-200"
                             :class="open === {{ $i }} ? 'rotate-180 text-neutral-900' : 'text-neutral-600'"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div
                        x-show="open === {{ $i }}"
                        x-collapse.duration.200ms
                        x-cloak
                    >
                        <p class="px-6 pb-4 text-neutral-600 text-sm leading-relaxed">{{ $faq['a'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
