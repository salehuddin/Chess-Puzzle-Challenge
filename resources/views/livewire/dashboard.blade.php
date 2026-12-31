<x-slot name="title">Dashboard — Chess Puzzle Challenge</x-slot>

<div>
    <x-ui.page-header title="My dashboard" :subtitle="'Welcome back, '.auth()->user()->name.'.'">
        <x-slot name="actions">
            <a href="{{ route('challenges.index') }}" class="btn btn-outline">Browse challenges</a>
        </x-slot>
    </x-ui.page-header>

    <div
        role="tablist"
        aria-label="Dashboard"
        class="mb-8 flex gap-6 border-b border-neutral-200"
        x-data="{
            move(event) {
                const tabs = [...this.$el.querySelectorAll('[role=tab]')];
                const step = event.key === 'ArrowRight' ? 1 : -1;
                const next = tabs[(tabs.indexOf(document.activeElement) + step + tabs.length) % tabs.length];
                next.focus();
                next.click();
            },
        }"
        @keydown.arrow-right.prevent="move($event)"
        @keydown.arrow-left.prevent="move($event)"
    >
        @foreach(['challenges' => ['Challenges', $cardCount], 'orders' => ['Orders', $orders->count()]] as $tab => [$label, $count])
            <button
                type="button"
                role="tab"
                id="tab-{{ $tab }}"
                aria-controls="panel-{{ $tab }}"
                aria-selected="{{ $activeTab === $tab ? 'true' : 'false' }}"
                tabindex="{{ $activeTab === $tab ? '0' : '-1' }}"
                wire:click="setTab('{{ $tab }}')"
                @class([
                    '-mb-px flex min-h-11 cursor-pointer items-center gap-2 whitespace-nowrap border-b-4 px-1 text-sm font-semibold',
                    'border-brand text-neutral-900' => $activeTab === $tab,
                    'border-transparent text-neutral-600 hover:text-neutral-900' => $activeTab !== $tab,
                ])
            >
                {{ $label }}
                @if($count > 0)
                    <x-ui.badge>{{ $count }}</x-ui.badge>
                @endif
            </button>
        @endforeach
    </div>

    <div role="tabpanel" id="panel-challenges" aria-labelledby="tab-challenges" @if($activeTab !== 'challenges') hidden @endif>
        @if($activeTab === 'challenges')
            <div class="space-y-10" wire:key="tab-challenges">
                @if($pendingMedalRequests->isNotEmpty())
                    <x-ui.card data-section="claim">
                        <div class="flex items-start gap-4">
                            <div class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand text-neutral-900">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="15" r="6" stroke-width="2"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 9.8L5 3h5l2 4 2-4h5l-4 6.8"/></svg>
                            </div>
                            <div class="min-w-0">
                                <h2 class="text-xl font-bold text-neutral-900">{{ $pendingMedalRequests->count() > 1 ? 'Claim your physical medals' : 'Claim your physical medal' }}</h2>
                                <p class="mt-1 text-sm text-neutral-600">Confirm your shipping address and we'll send it to you.</p>
                            </div>
                        </div>
                        <ul class="mt-4 divide-y divide-neutral-200 border-t border-neutral-200">
                            @foreach($pendingMedalRequests as $request)
                                <li class="flex flex-col gap-2 py-3 last:pb-0 sm:flex-row sm:items-center sm:justify-between" wire:key="claim-{{ $request->id }}">
                                    <p class="min-w-0 break-words font-semibold text-neutral-900">{{ $request->challenge->name }}</p>
                                    <a href="{{ route('medal-request', $request->enrollment_id) }}" class="btn btn-primary shrink-0">Request medal</a>
                                </li>
                            @endforeach
                        </ul>
                    </x-ui.card>
                @endif

                @if($cardCount === 0)
                    <x-ui.empty-state title="No challenges yet" icon="♟">
                        Pick a challenge, solve its puzzles, and earn a digital sticker. Paid challenges also come with a physical medal.
                        @if($comingSoon)
                            <span class="mt-3 flex flex-wrap items-center justify-center gap-2">Paid challenges aren't open yet. <x-ui.badge>Coming soon</x-ui.badge></span>
                        @endif
                        <x-slot name="actions">
                            @if($comingSoon)
                                <x-challenge.try-link :free="$freeChallenge" class="btn-outline" />
                            @endif
                            <a href="{{ route('challenges.index') }}" class="btn btn-primary">Browse challenges</a>
                        </x-slot>
                    </x-ui.empty-state>
                @endif

                @foreach(['active' => ['In progress', $activeCards], 'unstarted' => ['Ready to start', $unstartedCards], 'pending' => ['Awaiting payment', $pendingCards], 'locked' => ['Locked', $lockedCards], 'finished' => ['Completed', $completedCards]] as $section => [$heading, $cards])
                    @continue($cards->isEmpty())

                    @php $single = $cards->count() === 1; @endphp

                    <section data-section="{{ $section }}" wire:key="section-{{ $section }}">
                        <h2 class="mb-4 text-xl font-bold text-neutral-900">{{ $heading }}</h2>

                        <div @class([
                            'grid grid-cols-1 gap-4',
                            'md:grid-cols-2' => ! $single,
                            'lg:grid-cols-3' => $cards->count() > 2,
                        ])>
                            @foreach($cards as $card)
                                <x-ui.card :class="'flex flex-col gap-5 '.($single ? 'sm:flex-row sm:items-center' : '')" wire:key="card-{{ $card->id }}">
                                    <div class="flex min-w-0 flex-1 items-start gap-4">
                                        @if($card->artwork)
                                            <img src="{{ Storage::url($card->artwork) }}" alt="" class="h-16 w-16 shrink-0 rounded-xl object-cover ring-1 ring-neutral-900/10" loading="lazy">
                                        @else
                                            <div class="grid h-16 w-16 shrink-0 place-items-center rounded-xl bg-neutral-100 text-2xl text-neutral-500" aria-hidden="true">♟&#xFE0E;</div>
                                        @endif

                                        <div class="min-w-0 flex-1">
                                            <h3 class="break-words text-lg font-bold text-neutral-900">{{ $card->challenge->name }}</h3>

                                            @if($section === 'active')
                                                @php
                                                    $total = $card->challenge->puzzles_count ?? 0;
                                                    $percent = $total > 0 ? (int) round(($card->solved_puzzles_count / $total) * 100) : 0;
                                                @endphp
                                                <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-neutral-200" role="progressbar" aria-label="{{ $card->challenge->name }} progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
                                                    <div class="h-full rounded-full bg-brand" style="width: {{ $percent }}%"></div>
                                                </div>
                                                <p class="mt-2 text-sm text-neutral-600">{{ $card->solved_puzzles_count }} / {{ $total }} puzzles · {{ $percent }}%</p>
                                            @elseif($section === 'unstarted')
                                                <x-ui.badge class="mt-2">Free</x-ui.badge>
                                            @elseif($section === 'locked')
                                                <x-ui.badge tone="error" class="mt-2">{{ $card->status === 'refunded' ? 'Refunded' : 'Payment failed' }}</x-ui.badge>
                                            @elseif($section === 'pending')
                                                <x-ui.badge tone="warning" class="mt-2">Pending payment</x-ui.badge>
                                                <p class="mt-2 text-sm text-neutral-600">Ordered {{ $card->created_at->format('M j, Y') }}</p>
                                            @else
                                                <x-ui.badge :tone="match ($card->finished_label) { 'Medal to claim' => 'brand', 'Shipped' => 'dark', 'Delivered' => 'success', default => 'neutral' }" class="mt-2">{{ $card->finished_label }}</x-ui.badge>
                                                @if($card->completed_at)
                                                    <p class="mt-2 text-sm text-neutral-600">Completed {{ $card->completed_at->format('M j, Y') }}</p>
                                                @endif
                                            @endif
                                        </div>
                                    </div>

                                    <div @class(['mt-auto flex flex-col gap-2', 'sm:mt-0 sm:w-56 sm:shrink-0' => $single])>
                                        @if($section === 'active')
                                            <a href="{{ route('play', $card->enrollment_id) }}" class="btn btn-primary">{{ $card->solved_puzzles_count > 0 ? 'Continue playing' : 'Start challenge' }}</a>
                                        @elseif($section === 'unstarted')
                                            <a href="{{ route('challenges.enroll', $card->challenge) }}" class="btn btn-primary">Start challenge</a>
                                        @elseif($section === 'pending')
                                            @if($canPay)
                                                <a href="{{ route('checkout.show', $card->order_id) }}" class="btn btn-primary">Complete payment</a>
                                            @else
                                                <a href="{{ route('checkout.show', $card->order_id) }}" class="btn btn-outline">View order</a>
                                                <p class="text-center text-xs text-neutral-600">Online payment isn't open yet.</p>
                                            @endif
                                        @elseif($card->finished_label === 'Shipped' && $card->tracking_url)
                                            <a href="{{ $card->tracking_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline">Track package{{ $card->courier ? ' ('.$card->courier.')' : '' }}</a>
                                        @endif
                                        <a href="{{ route('enrollments.show', $card->enrollment_id) }}" class="inline-flex min-h-10 items-center justify-center text-sm font-semibold text-neutral-700 underline underline-offset-4 hover:text-neutral-900" wire:navigate>View details</a>
                                    </div>
                                </x-ui.card>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </div>

    <div role="tabpanel" id="panel-orders" aria-labelledby="tab-orders" @if($activeTab !== 'orders') hidden @endif>
        @if($activeTab === 'orders')
            <div class="space-y-4" wire:key="tab-orders">
                <h2 class="text-xl font-bold text-neutral-900">Order history</h2>

                @forelse($orders as $order)
                    @php
                        $currency = strtoupper($order->currency);
                        $symbol = $currency === 'MYR' ? 'RM' : $currency;
                        $tone = match ($order->status) {
                            'paid' => 'success',
                            'pending' => 'warning',
                            'failed' => 'error',
                            default => 'neutral',
                        };
                    @endphp
                    <x-ui.card wire:key="order-{{ $order->id }}">
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-neutral-200 pb-4">
                            <div>
                                <h3 class="font-bold text-neutral-900">Order #{{ $order->id }}</h3>
                                <p class="text-sm text-neutral-600">{{ $order->created_at->format('M j, Y \a\t g:i A') }}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <x-ui.badge :tone="$tone">{{ ucfirst($order->status) }}</x-ui.badge>
                                @if(in_array($currency, ['MYR', 'USD'], true))
                                    <x-ui.price :myr="$currency === 'MYR' ? $order->total_amount : null" :usd="$currency === 'USD' ? $order->total_amount : null" />
                                @else
                                    <p class="font-display text-2xl font-black text-neutral-900">{{ $symbol }} {{ number_format((float) $order->total_amount, 2) }}</p>
                                @endif
                            </div>
                        </div>

                        <ul class="divide-y divide-neutral-200">
                            @foreach($order->items as $item)
                                <li class="flex items-start justify-between gap-3 py-3">
                                    <div class="min-w-0">
                                        <p class="break-words font-medium text-neutral-900">{{ $item->name_snapshot }}</p>
                                        <p class="break-all text-xs text-neutral-500">{{ $item->sku_snapshot }} · Qty {{ $item->quantity }}</p>
                                        @foreach($item->enrollments as $enrollment)
                                            <a href="{{ route('enrollments.show', $enrollment->id) }}" class="mr-3 inline-flex min-h-6 items-center text-sm text-neutral-700 underline underline-offset-4 hover:text-neutral-900">View enrollment ({{ $enrollment->status }})</a>
                                        @endforeach
                                    </div>
                                    <p class="shrink-0 whitespace-nowrap font-medium text-neutral-700">{{ $symbol }} {{ number_format((float) $item->line_total, 2) }}</p>
                                </li>
                            @endforeach
                        </ul>

                        @if($order->status === 'pending')
                            <div class="flex flex-wrap items-center gap-3 border-t border-neutral-200 pt-4">
                                @if($freeChallenge = $order->unpaidFreeChallenge())
                                    <a href="{{ route('challenges.enroll', $freeChallenge) }}" class="btn btn-primary">Start challenge</a>
                                @elseif($canPay)
                                    <a href="{{ route('checkout.show', $order) }}" class="btn btn-primary">Complete payment</a>
                                @else
                                    <a href="{{ route('checkout.show', $order) }}" class="btn btn-outline">View order</a>
                                    <p class="text-sm text-neutral-600">Online payment isn't open yet.</p>
                                @endif
                            </div>
                        @endif
                    </x-ui.card>
                @empty
                    <x-ui.empty-state title="No orders yet">
                        Your purchases will show up here.
                        <x-slot name="actions">
                            <a href="{{ route('challenges.index') }}" class="btn btn-primary">Browse challenges</a>
                        </x-slot>
                    </x-ui.empty-state>
                @endforelse
            </div>
        @endif
    </div>
</div>
