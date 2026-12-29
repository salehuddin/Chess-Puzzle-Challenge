<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

#[Fillable([
    'user_id',
    'challenge_id',
    'order_item_id',
    'status',
    'activated_at',
    'completed_at',
])]
class Enrollment extends Model
{
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activated_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function challenge(): BelongsTo
    {
        return $this->belongsTo(Challenge::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function fulfillment(): HasOne
    {
        return $this->hasOne(Fulfillment::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /**
     * The earned sticker for this enrollment's challenge (if any).
     *
     * Stickers are keyed by (user_id, challenge_id) rather than enrollment_id,
     * so we go through this enrollment's own row and match on both columns.
     * Comparing columns (not $this->user_id) keeps eager loading correct, where
     * the relation is built on an empty model. We also require `unlocked_at` to be set (a row with `unlocked_at = null` is a "locked"
     * placeholder that shouldn't surface as an earned sticker here).
     */
    public function sticker(): HasOneThrough
    {
        return $this->hasOneThrough(Sticker::class, self::class, 'id', 'challenge_id', 'id', 'challenge_id')
            ->whereColumn('stickers.user_id', 'enrollments.user_id')
            ->whereNotNull('stickers.unlocked_at');
    }

    /**
     * This user's puzzle-by-puzzle solve progress for this enrollment's challenge.
     *
     * Joined through this enrollment's own row for the same reason as sticker():
     * $this->user_id is empty while eager loading.
     */
    public function puzzleProgress(): HasManyThrough
    {
        return $this->hasManyThrough(PuzzleProgress::class, self::class, 'id', 'challenge_id', 'id', 'challenge_id')
            ->whereColumn('puzzle_progress.user_id', 'enrollments.user_id')
            ->whereNotNull('puzzle_progress.solved_at');
    }

    /**
     * Whether this enrollment comes with a physical medal. Someone who paid, or
     * who already has a fulfillment, gets one. Otherwise an active enrollment
     * follows the challenge's current price, and a completed one is final: it
     * has no medal, whatever the price becomes later.
     *
     * Reads challenge (price_myr, price_usd), orderItem.line_total and
     * fulfillment: eager load those when calling this for a list.
     */
    public function earnsMedal(): bool
    {
        return $this->fulfillment !== null
            || $this->wasPaidFor()
            || ($this->status !== 'completed' && $this->challenge->awardsMedal());
    }

    /**
     * Fixes the medal result at the moment of completion: creates the pending
     * fulfillment if the player paid or the challenge awards a medal today.
     */
    public function recordMedal(): void
    {
        $this->load(['challenge', 'orderItem.order', 'fulfillment']);

        if ($this->fulfillment === null && ($this->wasPaidFor() || $this->challenge->awardsMedal())) {
            Fulfillment::query()->firstOrCreate(['enrollment_id' => $this->id], ['status' => 'pending']);
            $this->load('fulfillment');
        }
    }

    private function wasPaidFor(): bool
    {
        return (float) ($this->orderItem?->line_total ?? 0) > 0
            && $this->orderItem->order?->status === 'paid';
    }

    /**
     * Why the puzzles and the medal request are closed to this player, or null
     * when they are open. An enrollment without an order (given by staff) is open.
     */
    public function lockedReason(): ?string
    {
        return match ($this->orderItem?->order?->status) {
            'pending' => "The payment for this order isn't complete yet, so the puzzles are locked.",
            'failed' => "The payment for this order didn't go through, so the puzzles are locked.",
            'refunded' => 'This order was refunded, so the puzzles are locked.',
            default => null,
        };
    }

    /**
     * Single source of truth for the enrollment's display status.
     *
     * Consolidates the triply-duplicated logic that previously lived in
     * Dashboard::buildCards(), OrderTracking::buildTrackingData(), and
     * ChallengeShow::loadUserEnrollment() into one method on the model.
     *
     * Returns one of: 'pending', 'failed', 'refunded', 'active', 'completed',
     * 'medal_pending', 'preparing', 'shipped'. A shipped medal stays shipped
     * whatever happens to the order.
     */
    public function derivedStatus(): string
    {
        $fulfillment = $this->fulfillment;
        $orderStatus = $this->orderItem?->order?->status;

        if (in_array($orderStatus, ['pending', 'failed', 'refunded'], true)
            && ! in_array($fulfillment?->status, ['shipped', 'delivered'], true)) {
            return $orderStatus;
        }

        return match (true) {
            in_array($fulfillment?->status, ['shipped', 'delivered'], true) => 'shipped',
            $fulfillment?->status === 'ready_to_ship' => 'preparing',
            $this->status === 'completed' && $fulfillment?->status === 'pending' => 'medal_pending',
            $this->status === 'completed' => 'completed',
            default => 'active',
        };
    }

    /**
     * Number of puzzles marked as skipped (and not yet solved) in this enrollment.
     */
    public function skipsUsed(): int
    {
        return (int) PuzzleProgress::query()
            ->where('user_id', $this->user_id)
            ->where('challenge_id', $this->challenge_id)
            ->whereNotNull('skipped_at')
            ->whereNull('solved_at')
            ->count();
    }

    /**
     * Remaining skip tokens for this enrollment, or null when the challenge
     * does not use the strict_skip navigation mode.
     */
    public function skipsRemaining(): ?int
    {
        $total = $this->challenge->effectiveSkipTokenCount();

        if ($total === null) {
            return null;
        }

        return max(0, $total - $this->skipsUsed());
    }
}
