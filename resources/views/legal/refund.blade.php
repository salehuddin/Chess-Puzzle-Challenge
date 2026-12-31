<x-legal.page :$page :$title :$draft>
    <section>
        <h2>Free challenges</h2>
        <p>Free challenges cost nothing, so there is nothing to refund.</p>
        @unless($paymentsOpen)
            <p>Online payment is not open yet, so nothing can be bought at the moment.</p>
        @endunless
    </section>

    <section>
        <h2>Paid challenges and bundles</h2>
        <p><x-legal.value field="refund_window" /></p>
        <p><x-legal.value field="after_solving" /></p>
        <p>When an order is refunded, its puzzles are locked.</p>
    </section>

    <section>
        <h2>Medals</h2>
        <p><x-legal.value field="damaged_lost" /></p>
        <p><x-legal.value field="delivery_time" /></p>
    </section>

    <section>
        <h2>How to ask</h2>
        <p>Email us with your order number, which you can find under Orders on your dashboard.</p>
        <x-legal.business :$draft />
    </section>

    <section>
        <h2>Your rights</h2>
        <p>This policy does not take away rights you have under Malaysian law, including the Consumer Protection Act 1999.</p>
    </section>
</x-legal.page>
