<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Removes what a deleted account leaves behind outside the database cascades.
 * Called from the User "deleted" event, inside the delete's transaction.
 */
class AccountEraser
{
    public function erase(User $user): void
    {
        $id = $user->getKey();

        // The history is the only record of photos that were replaced, so read it first.
        $avatars = $user->activities()->get()
            ->flatMap(fn ($activity) => [
                data_get($activity->attribute_changes, 'old.avatar'),
                data_get($activity->attribute_changes, 'attributes.avatar'),
            ])
            ->push($user->getRawOriginal('avatar'))
            ->filter(fn (mixed $path): bool => is_string($path)
                && Str::startsWith($path, 'avatars/')
                && strlen($path) > strlen('avatars/')
                && ! Str::contains($path, '..'))
            ->unique()
            ->values()
            ->all();

        // Includes the copy of every field that the deletion has just logged.
        $user->activities()->delete();

        // All that stays: the account number, who deleted it and when.
        $actorId = $user->deletedBy ?? auth()->id();

        config('activitylog.activity_model')::query()->create([
            'log_name' => 'user',
            'description' => 'Deleted user account',
            'event' => 'deleted',
            'subject_type' => $user->getMorphClass(),
            'subject_id' => $id,
            'causer_type' => $actorId === null ? null : $user->getMorphClass(),
            'causer_id' => $actorId,
        ]);

        $user->notifications()->delete();

        DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $id)
            ->delete();

        DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))
            ->where('email', $user->getRawOriginal('email'))
            ->delete();

        // Files cannot be rolled back, so they go only once the delete is committed.
        DB::afterCommit(fn () => $this->deleteAvatars($id, $avatars));
    }

    /**
     * The recorded avatars, and any saved under this account's number.
     * A storage problem is reported, never thrown: the account is already gone.
     *
     * @param  list<string>  $recorded
     */
    private function deleteAvatars(int $userId, array $recorded): void
    {
        try {
            $disk = Storage::disk('public');

            $paths = collect($disk->files('avatars'))
                ->filter(fn (string $path): bool => Str::startsWith($path, "avatars/user-{$userId}."))
                ->merge(array_filter($recorded, fn (string $path): bool => $disk->exists($path)))
                ->unique();

            foreach ($paths as $path) {
                // Never a file another account still points to.
                if (User::query()->where('avatar', $path)->exists()) {
                    continue;
                }

                if (! $disk->delete($path)) {
                    Log::warning('The avatar of a deleted account could not be removed.', ['user_id' => $userId]);
                }
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
