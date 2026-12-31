<x-legal.page :$page :$title :$draft>
    <section>
        <h2>Who you are dealing with</h2>
        <p>These terms apply when you use Chess Puzzle Challenge, run by:</p>
        <x-legal.business :$draft />
    </section>

    <section>
        <h2>Your account</h2>
        <p>Give accurate details and keep your password to yourself. Do not use someone else's account or try to disrupt the site. We may close an account that does.</p>
        <p><x-legal.value field="minimum_age" /></p>
    </section>

    <section>
        <h2>Challenges</h2>
        <ul>
            <li>A challenge is a set of chess puzzles from the Lichess puzzle database. You solve them on the site, with no time limit.</li>
            <li>Any checkmate counts as a solution. Hints are free, and after some wrong tries you can see the solution, which still counts as solved.</li>
            <li>A free challenge earns a digital sticker only. A paid challenge earns a sticker and a physical medal.</li>
            <li>We may correct puzzles or withdraw a challenge from sale. We may change these terms; this page shows the current version.</li>
        </ul>
    </section>

    <section>
        <h2>Price and payment</h2>
        @if($paymentsOpen)
            <p>The price is shown before you pay. A paid challenge unlocks once payment succeeds.</p>
        @else
            <p>Online payment is not open yet, so paid challenges and bundles cannot be bought at the moment. Free challenges are open.</p>
        @endif
    </section>

    <section>
        <h2>Medals</h2>
        <ul>
            <li>After finishing a paid challenge, request your medal on the site and give your shipping address. Check it carefully.</li>
            <li>Medals are custom designed, held in limited stock that is replenished, and sent from our warehouse to addresses within Malaysia only.</li>
        </ul>
        <p><x-legal.value field="delivery_time" /></p>
    </section>

    <section>
        <h2>Reviews</h2>
        <p>Reviews are optional. By submitting one, you let us show it on the site with your first name.</p>
    </section>

    <section>
        <h2>Refunds and your rights</h2>
        <p>
            @if(\App\Support\Legal::isPublic('refund'))
                See our <a href="{{ route('legal.refund') }}">refund policy</a>.
            @else
                Contact us about a refund.
            @endif
            Nothing in these terms takes away rights you have under Malaysian law, including the Consumer Protection Act 1999.
        </p>
        <p>These terms are governed by the law of Malaysia.</p>
    </section>
</x-legal.page>
