<?php

namespace App\Models;

use App\Services\Settings;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'name',
    'slug',
    'sku',
    'description',
    'price_usd',
    'price_myr',
    'is_active',
])]
class Bundle extends Model
{
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected static function booted(): void
    {
        static::created(function (Bundle $bundle) {
            if (blank($bundle->sku)) {
                $bundle->sku = sprintf('BUND-%05d', $bundle->id);
                $bundle->saveQuietly();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'sku' => 'string',
            'price_usd' => 'decimal:2',
            'price_myr' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The challenges included in this bundle.
     */
    public function challenges(): BelongsToMany
    {
        return $this->belongsToMany(Challenge::class)
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    /**
     * Cannot be bought because payments are not open. A bundle has no free
     * unlock (a 0 price still makes an order to be paid), so unlike a challenge
     * its price does not matter.
     */
    public function isComingSoon(): bool
    {
        return ! Settings::paymentsOpen();
    }

    /**
     * How much less the bundle costs in MYR than its challenges bought one by
     * one. Zero when it is not cheaper.
     */
    public function savingMyr(): float
    {
        $separately = $this->challenges->sum(fn (Challenge $challenge): float => (float) $challenge->price_myr);

        return max(0.0, round($separately - (float) $this->price_myr, 2));
    }

    /**
     * Scope to bundles the public may buy: active, with no hidden challenge inside.
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('is_active'), true)
            ->whereDoesntHave('challenges', fn (Builder $challenges) => $challenges->whereNot(
                fn (Builder $challenge) => $challenge->available()
            ));
    }

    /**
     * Scope to only active bundles.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
