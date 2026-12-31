<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\AccountEraser;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'username', 'email', 'password', 'avatar', 'bio', 'profile_is_public', 'address_line1', 'address_line2', 'city', 'state', 'postcode', 'country', 'notification_preferences'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, LogsActivity, Notifiable;

    /**
     * Who is deleting this account, when nobody is signed in any more.
     */
    public ?int $deletedBy = null;

    /**
     * Runs after the trait listeners, so the activity logger has already
     * written its copy of the deleted account.
     */
    protected static function booted(): void
    {
        static::deleted(fn (User $user) => app(AccountEraser::class)->erase($user));
    }

    /**
     * The account and what it leaves behind go together, or not at all. Every
     * delete goes through here, including Filament's one-by-one bulk delete;
     * a query-builder delete would not.
     */
    public function delete(): ?bool
    {
        return DB::transaction(fn () => parent::delete());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'profile_is_public' => 'boolean',
            'notification_preferences' => 'array',
        ];
    }

    /**
     * Notification types that players can manage from their profile.
     * Staff-only notifications are intentionally not included here.
     *
     * @return array<string, string>
     */
    public static function playerNotificationTypes(): array
    {
        return [
            'enrollment_activated' => 'Challenge enrollment',
            'challenge_completed' => 'Challenge completion',
            'medal_shipped' => 'Medal shipped',
            'medal_delivered' => 'Medal delivered',
            'review_featured' => 'Review published or featured',
        ];
    }

    public function wantsNotification(string $type, string $channel): bool
    {
        return (bool) data_get($this->notification_preferences, "{$type}.{$channel}", true);
    }

    /**
     * @return array<string, array<string, bool>>
     */
    public function defaultNotificationPreferences(): array
    {
        $preferences = [];

        foreach (array_keys(self::playerNotificationTypes()) as $type) {
            $preferences[$type] = ['database' => true, 'mail' => true];
        }

        return $preferences;
    }

    /**
     * @return array<string, array<string, bool>>
     */
    public function notificationPreferences(): array
    {
        return array_replace_recursive($this->defaultNotificationPreferences(), $this->notification_preferences ?? []);
    }

    /**
     * The orders placed by this user.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * The challenge enrollments this user owns.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Puzzle progress records for this user.
     */
    public function puzzleProgress(): HasMany
    {
        return $this->hasMany(PuzzleProgress::class);
    }

    /**
     * The stickers (digital badges) this user has earned.
     */
    public function stickers(): HasMany
    {
        return $this->hasMany(Sticker::class);
    }

    /**
     * Player reviews this user has submitted.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function isEditor(): bool
    {
        return $this->hasRole('editor');
    }

    public function isFulfillment(): bool
    {
        return $this->hasRole('fulfillment');
    }

    public function isStaff(): bool
    {
        return $this->isAdmin() || $this->isEditor() || $this->isFulfillment();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'admin') {
            return $this->isStaff();
        }

        return true;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('user')
            ->logFillable()
            ->logOnlyDirty()
            ->logExcept(['password', 'remember_token'])
            ->setDescriptionForEvent(fn (string $event): string => match ($event) {
                'created' => 'Created user account',
                'updated' => 'Updated user account',
                'deleted' => 'Deleted user account',
                default => $event,
            });
    }

    /**
     * Activity log entries where this user is the recorded subject.
     *
     * @return MorphMany<Activity, $this>
     */
    public function activities(): MorphMany
    {
        return $this->morphMany(config('activitylog.activity_model'), 'subject');
    }

    /**
     * Activity log entries caused by this user (actions they performed).
     *
     * @return MorphMany<Activity, $this>
     */
    public function causedActivities(): MorphMany
    {
        return $this->morphMany(config('activitylog.activity_model'), 'causer');
    }

    /**
     * Sum of total_amount across this user's paid orders, in the given currency.
     */
    public function paidRevenue(string $currency = 'USD'): float
    {
        return (float) $this->orders()
            ->where('status', 'paid')
            ->where('currency', $currency)
            ->sum('total_amount');
    }

    /**
     * Count of this user's paid orders.
     */
    public function paidOrdersCount(): int
    {
        return $this->orders()->paidWithMoney()->count();
    }

    /**
     * Count of challenges this user has completed.
     */
    public function completedChallengesCount(): int
    {
        return $this->enrollments()->where('status', 'completed')->count();
    }

    /**
     * Count of puzzles this user has solved across all challenges.
     */
    public function solvedPuzzlesCount(): int
    {
        return $this->puzzleProgress()->whereNotNull('solved_at')->count();
    }

    /**
     * Count of digital stickers (medal badges) this user has earned.
     */
    public function stickersCount(): int
    {
        return $this->stickers()->whereNotNull('unlocked_at')->count();
    }

    /**
     * Whether this user's profile is publicly viewable.
     */
    public function isPubliclyViewable(): bool
    {
        return $this->profile_is_public && filled($this->username);
    }

    /**
     * Return a snapshot-ready array of the user's default address.
     *
     * @return array<string, string|null>
     */
    public function addressSnapshot(): array
    {
        return [
            'address_line1' => $this->address_line1,
            'address_line2' => $this->address_line2,
            'city' => $this->city,
            'state' => $this->state,
            'postcode' => $this->postcode,
            'country' => $this->country,
        ];
    }
}
