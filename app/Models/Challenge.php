<?php

namespace App\Models;

use App\Services\Settings;
use App\Support\NavigationMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'sku',
    'status',
    'description',
    'meta_title',
    'meta_description',
    'medal_artwork',
    'sticker_artwork',
    'poster_image',
    'medal_images',
    'content_blocks',
    'image_gallery',
    'videos',
    'terms_and_conditions',
    'faq',
    'rules',
    'price_usd',
    'price_myr',
    'is_active',
    'puzzle_navigation_mode',
    'skip_token_count',
    'autosolve_threshold',
    'medal_weight',
    'medal_length',
    'medal_width',
    'medal_height',
    'medal_stock_on_hand',
    'medal_reorder_threshold',
    'medal_reorder_quantity',
])]
class Challenge extends Model
{
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected static function booted(): void
    {
        static::created(function (Challenge $challenge) {
            if (blank($challenge->sku)) {
                $challenge->sku = sprintf('CHAL-%05d', $challenge->id);
                $challenge->saveQuietly();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'sku' => 'string',
            'status' => 'string',
            'rules' => 'array',
            'medal_images' => 'array',
            'content_blocks' => 'array',
            'image_gallery' => 'array',
            'videos' => 'array',
            'faq' => 'array',
            'price_usd' => 'decimal:2',
            'price_myr' => 'decimal:2',
            'is_active' => 'boolean',
            'puzzle_navigation_mode' => NavigationMode::class,
            'skip_token_count' => 'integer',
            'autosolve_threshold' => 'integer',
            'medal_weight' => 'decimal:2',
            'medal_length' => 'decimal:2',
            'medal_width' => 'decimal:2',
            'medal_height' => 'decimal:2',
            'medal_stock_on_hand' => 'integer',
            'medal_reorder_threshold' => 'integer',
            'medal_reorder_quantity' => 'integer',
        ];
    }

    /**
     * The puzzles in this challenge, ordered by sequence.
     */
    public function puzzles(): BelongsToMany
    {
        return $this->belongsToMany(Puzzle::class)
            ->withPivot('sequence')
            ->orderByPivot('sequence');
    }

    /**
     * The bundles this challenge belongs to.
     */
    public function bundles(): BelongsToMany
    {
        return $this->belongsToMany(Bundle::class)
            ->withPivot('sort_order');
    }

    /**
     * The puzzle progress records for this challenge.
     */
    public function puzzleProgress(): HasMany
    {
        return $this->hasMany(PuzzleProgress::class);
    }

    /**
     * The V2 enrollments for this challenge.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * The stickers earned for completing this challenge.
     */
    public function stickers(): HasMany
    {
        return $this->hasMany(Sticker::class);
    }

    /**
     * Player reviews submitted for this challenge.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * The stock movement audit log for this challenge's medal.
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(MedalStockMovement::class);
    }

    /**
     * Total puzzles attached to this challenge.
     *
     * Derived dynamically from the puzzles relationship rather than a stored
     * column so it always reflects the actual attached puzzle set. Prefers
     * the `puzzles_count` aggregate (via `withCount`/`loadCount`) when present,
     * or the loaded relation collection, falling back to a live query.
     */
    public function getPuzzleCountAttribute(): int
    {
        if (array_key_exists('puzzles_count', $this->attributes)) {
            return (int) $this->attributes['puzzles_count'];
        }

        if ($this->relationLoaded('puzzles')) {
            return $this->puzzles->count();
        }

        return (int) $this->puzzles()->count();
    }

    /**
     * Medals reserved by fulfillments that are ready to ship but not yet shipped.
     */
    public function getMedalStockReservedAttribute(): int
    {
        return (int) Fulfillment::query()
            ->where('status', 'ready_to_ship')
            ->whereHas('enrollment', fn ($query) => $query->where('challenge_id', $this->id))
            ->count();
    }

    /**
     * Medals available to dispatch = on hand - reserved.
     */
    public function getMedalStockAvailableAttribute(): int
    {
        return max(0, (int) $this->medal_stock_on_hand - $this->medal_stock_reserved);
    }

    /**
     * Whether this medal is out of stock (no available medals).
     */
    public function getMedalIsOutOfStockAttribute(): bool
    {
        return $this->medal_stock_available <= 0;
    }

    /**
     * Whether this medal is below the reorder threshold (but not out of stock).
     */
    public function getMedalIsLowStockAttribute(): bool
    {
        return $this->medal_stock_available > 0
            && $this->medal_stock_available <= $this->medal_reorder_threshold;
    }

    /**
     * Scope to challenges the public may see. See isAvailable().
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('is_active'), true)
            ->where($query->qualifyColumn('status'), 'published');
    }

    /**
     * While payments are closed only free challenges can be played, so lists
     * show them first. With payments open the order is left alone.
     */
    public function scopeFreeFirstWhilePaymentsClosed(Builder $query): Builder
    {
        return $query->when(! Settings::paymentsOpen(), fn (Builder $query) => $query
            ->orderByRaw('case when price_myr = 0 and price_usd = 0 then 0 else 1 end')
            ->orderBy($query->qualifyColumn('id')));
    }

    /**
     * Scope to only active challenges.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Free means at least one price is set and every price that is set is 0
     * (the same rule as x-ui.price). No price at all means "not priced yet".
     */
    public function isFree(): bool
    {
        $prices = array_filter(
            [$this->price_myr, $this->price_usd],
            fn ($price) => $price !== null && $price !== '',
        );

        // A negative price is a mistake, not a free challenge.
        return $prices !== [] && array_filter($prices, fn ($price) => (float) $price !== 0.0) === [];
    }

    public function awardsMedal(): bool
    {
        return ! $this->isFree();
    }

    /**
     * Costs money, and nobody can pay yet. This says nothing about who is
     * looking: staff and existing enrollments are handled by the caller.
     */
    public function isComingSoon(): bool
    {
        return ! $this->isFree() && ! Settings::paymentsOpen();
    }

    /**
     * Public means published and switched on. Only public challenges are listed
     * or open for enrollment; scopeAvailable() is the same rule as a query.
     */
    public function isAvailable(): bool
    {
        return $this->hiddenReason() === null;
    }

    /**
     * Why the public cannot see this challenge, or null when it can.
     */
    public function hiddenReason(): ?string
    {
        return match (true) {
            $this->status === 'archived' => 'Archived',
            $this->status !== 'published' => 'Draft',
            ! $this->is_active => 'Switched off',
            default => null,
        };
    }

    /**
     * A free challenge this viewer has not started, to offer in place of one
     * that is coming soon. Both price columns are NOT NULL, so 0 and 0 is isFree().
     */
    public static function firstFreeAvailable(?User $user = null): ?self
    {
        return self::available()->has('puzzles')
            ->when($user, fn (Builder $query) => $query->whereDoesntHave(
                'enrollments', fn (Builder $enrollments) => $enrollments->where('user_id', $user->id),
            ))
            ->where('price_myr', 0)
            ->where('price_usd', 0)
            ->orderBy('id')
            ->first();
    }

    /**
     * Staff and players who are already enrolled keep the page of a hidden challenge.
     */
    public function isVisibleTo(?User $user): bool
    {
        return $this->isAvailable()
            || ($user !== null && ($user->isStaff() || $user->enrollments()->where('challenge_id', $this->id)->exists()));
    }

    /**
     * A link that is safe to share with anyone.
     */
    public function publicUrl(): string
    {
        return $this->isAvailable() ? route('challenges.show', $this) : route('challenges.index');
    }

    /**
     * The default skip-token count when mode is strict_skip and no value is set.
     */
    public function effectiveSkipTokenCount(): ?int
    {
        if (! $this->puzzle_navigation_mode->allowsSkip()) {
            return null;
        }

        return $this->skip_token_count ?? 3;
    }

    /**
     * Wrong moves after which the player may see the solution, in every mode.
     */
    public function effectiveAutosolveThreshold(): int
    {
        return $this->autosolve_threshold ?? 3;
    }
}
