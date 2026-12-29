<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'status',
    'currency',
    'subtotal_amount',
    'discount_amount',
    'total_amount',
    'payment_provider',
    'payment_intent_id',
    'paid_at',
    'metadata',
])]
class Order extends Model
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
            'subtotal_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Paid orders where money changed hands: free enrollments also make a paid
     * order, of 0.
     */
    public function scopePaidWithMoney(Builder $query): Builder
    {
        return $query->where('status', 'paid')->where('total_amount', '>', 0);
    }

    /**
     * The open, free challenge an unpaid order was for, when it holds only that
     * challenge and nothing is owed. Such an order is completed by enrolling,
     * never through checkout.
     */
    public function unpaidFreeChallenge(): ?Challenge
    {
        if ($this->status !== 'pending' || (float) $this->total_amount > 0 || $this->items->count() !== 1) {
            return null;
        }

        $item = $this->items->first();

        if ($item->item_type !== 'challenge' || (float) $item->line_total > 0) {
            return null;
        }

        $challenge = Challenge::query()->find($item->item_id);

        return $challenge?->isFree() && $challenge->isAvailable() ? $challenge : null;
    }
}
