@php
    $sandbox = \App\Services\Settings::isPaymentSandbox();

    // Amounts are always shown in the order's own currency and never converted.
    $money = fn ($amount) => ($order->currency === 'MYR' ? 'RM' : $order->currency).' '.number_format((float) $amount, 2);
@endphp

<x-app-layout>
    <x-slot name="title">Checkout — {{ config('app.name') }}</x-slot>

    <div class="mx-auto max-w-3xl">
        <x-ui.page-header title="Checkout" subtitle="Review your order." />

        <div class="space-y-6">
            <x-ui.card>
                <h2 class="text-xl font-bold text-neutral-900">Order summary</h2>

                <div class="mt-2 divide-y divide-neutral-200">
                    @foreach($order->items as $item)
                        <div class="flex items-start justify-between gap-4 py-4">
                            <div class="min-w-0">
                                <p class="font-semibold text-neutral-900">{{ $item->name_snapshot }}</p>
                                <p class="break-all text-xs text-neutral-500">SKU {{ $item->sku_snapshot }}</p>
                            </div>
                            <p class="shrink-0 font-semibold text-neutral-900">{{ $money($item->line_total) }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="flex items-center justify-between gap-4 border-t border-neutral-300 pt-4">
                    <span class="text-lg font-bold text-neutral-900">Total</span>
                    <x-ui.price
                        class="text-right"
                        :myr="$order->currency === 'MYR' ? $order->total_amount : null"
                        :usd="$order->currency === 'USD' ? $order->total_amount : null"
                    />
                </div>
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-xl font-bold text-neutral-900">What happens next</h2>
                <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-neutral-600">
                    <li>Your purchase unlocks once payment succeeds.</li>
                    <li>You request the medal after finishing the challenge.</li>
                </ul>
            </x-ui.card>

            <x-legal.links :pages="['terms', 'refund']" lead="Before you buy, read our" />

            @if($sandbox)
                <x-ui.card>
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="text-xl font-bold text-neutral-900">Sandbox payment mode</h2>
                        <x-ui.badge tone="warning">Test mode</x-ui.badge>
                    </div>
                    <p class="mt-2 text-sm text-neutral-600">No real money will be charged. The button below simulates a successful payment.</p>

                    <form method="POST" action="{{ route('checkout.pay', $order) }}" class="mt-4">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-lg w-full">
                            Pay {{ $money($order->total_amount) }} with sandbox
                        </button>
                    </form>
                </x-ui.card>

                <p class="text-center">
                    <a href="{{ route('dashboard') }}" class="inline-block py-1 text-sm text-neutral-600 underline hover:text-neutral-900">Back to dashboard</a>
                </p>
            @else
                <x-ui.card class="border-l-4 border-l-brand">
                    <p class="font-semibold text-neutral-900">Online payment isn't open yet. Your order is saved.</p>
                    <a href="{{ route('dashboard') }}" class="btn btn-primary mt-4">Back to dashboard</a>
                </x-ui.card>
            @endif
        </div>
    </div>
</x-app-layout>
