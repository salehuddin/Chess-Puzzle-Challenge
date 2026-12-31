<?php

namespace App\Livewire;

use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\PuzzleProgress;
use App\Services\Settings;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

class Dashboard extends Component
{
    public string $activeTab = 'challenges';

    /**
     * @return Collection<int, object>
     */
    protected function buildCards(): Collection
    {
        $user = auth()->user();

        $enrollments = Enrollment::query()
            ->whereBelongsTo($user)
            ->with([
                'challenge' => fn ($query) => $query
                    ->select('id', 'name', 'slug', 'poster_image', 'medal_artwork', 'sticker_artwork', 'price_myr', 'price_usd')
                    ->withCount('puzzles'),
                'fulfillment',
                'orderItem.order:id,user_id,status,total_amount,created_at',
            ])
            ->latest()
            ->get();

        $challengeIds = $enrollments->pluck('challenge_id')->unique()->values();

        // One grouped query gives both the solved count and the last time each challenge was played.
        $progress = PuzzleProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('challenge_id', $challengeIds->all())
            ->selectRaw('challenge_id, COUNT(solved_at) as solved_count, MAX(updated_at) as last_played_at')
            ->groupBy('challenge_id')
            ->toBase()
            ->get()
            ->keyBy('challenge_id');

        return $enrollments->map(function (Enrollment $enrollment) use ($progress): object {
            $order = $enrollment->orderItem?->order;
            $fulfillment = $enrollment->fulfillment;
            $earnsMedal = $enrollment->earnsMedal();

            $status = match (true) {
                // Nothing to pay: the player only has to start it.
                $order?->unpaidFreeChallenge() !== null => 'unstarted',
                in_array($fulfillment?->status, ['shipped', 'delivered'], true) => 'shipped',
                $order?->status === 'pending' => 'pending',
                in_array($order?->status, ['failed', 'refunded'], true) => $order->status,
                $enrollment->status === 'completed' || $fulfillment?->status === 'ready_to_ship' => 'completed',
                default => 'active',
            };

            $medalRequestPending = $enrollment->status === 'completed' && $fulfillment?->status === 'pending';

            $finishedLabel = match (true) {
                $medalRequestPending => 'Medal to claim',
                $fulfillment?->status === 'delivered' => 'Delivered',
                $fulfillment?->status === 'shipped' => 'Shipped',
                $fulfillment?->status === 'ready_to_ship' => 'Being prepared',
                default => $earnsMedal ? 'Completed' : 'Sticker earned',
            };

            return (object) [
                'id' => $enrollment->id,
                'challenge' => $enrollment->challenge,
                'status' => $status,
                'created_at' => $order?->created_at ?? $enrollment->created_at,
                'completed_at' => $enrollment->completed_at,
                'tracking_url' => $fulfillment?->tracking_url,
                'courier' => $fulfillment?->courier,
                'solved_puzzles_count' => (int) ($progress->get($enrollment->challenge_id)?->solved_count ?? 0),
                'last_played_at' => (string) $progress->get($enrollment->challenge_id)?->last_played_at,
                'finished_label' => $finishedLabel,
                'artwork' => $enrollment->challenge->poster_image
                    ?: ($earnsMedal ? $enrollment->challenge->medal_artwork : $enrollment->challenge->sticker_artwork),
                'enrollment_id' => $enrollment->id,
                'order_id' => $order?->id,
                'medal_request_pending' => $medalRequestPending,
            ];
        });
    }

    /**
     * @return Collection<int, Order>
     */
    protected function buildOrdersData(): Collection
    {
        return Order::query()
            ->whereBelongsTo(auth()->user())
            ->with(['items.enrollments:id,order_item_id,status,completed_at'])
            ->latest()
            ->get();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $this->normaliseTab($tab);
    }

    protected function normaliseTab(string $tab): string
    {
        return in_array($tab, ['challenges', 'orders'], true) ? $tab : 'challenges';
    }

    #[Layout('layouts.app')]
    public function render()
    {
        // Older sessions may still hold the removed "collection" tab.
        $this->activeTab = $this->normaliseTab($this->activeTab);

        $cards = $this->buildCards();

        $comingSoon = $cards->isEmpty() && ! Settings::paymentsOpen() && ! auth()->user()->isStaff();

        return view('livewire.dashboard', [
            // Only the empty dashboard talks about buying.
            'comingSoon' => $comingSoon,
            'freeChallenge' => $comingSoon ? Challenge::firstFreeAvailable(auth()->user()) : null,
            'cardCount' => $cards->count(),
            // The sandbox is the only payment provider so far.
            'canPay' => Settings::isPaymentSandbox(),
            'unstartedCards' => $cards->where('status', 'unstarted')->values(),
            'pendingCards' => $cards->where('status', 'pending')->values(),
            'activeCards' => $cards->where('status', 'active')->sortByDesc('last_played_at')->values(),
            'lockedCards' => $cards->whereIn('status', ['failed', 'refunded'])->values(),
            'completedCards' => $cards->whereIn('status', ['completed', 'shipped'])->values(),
            'pendingMedalRequests' => $cards->where('medal_request_pending', true)->values(),
            'orders' => $this->buildOrdersData(),
        ]);
    }
}
