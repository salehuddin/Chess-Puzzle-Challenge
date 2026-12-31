<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_deleting_your_own_account_erases_what_it_left_behind(): void
    {
        $player = $this->playerWithTraces('gone');
        $other = $this->playerWithTraces('stays');
        $before = $this->traces($other);

        $this->actingAs($player)->delete('/profile', ['password' => 'password'])->assertRedirect('/');

        $this->assertErased($player, $player->id);
        $this->assertSame($before, $this->traces($other));
    }

    public function test_the_password_is_still_required(): void
    {
        $player = $this->playerWithTraces('kept');
        $before = $this->traces($player);

        $this->actingAs($player)->delete('/profile', ['password' => 'wrong'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertSame($before, $this->traces($player));
    }

    public function test_an_admin_deleting_from_the_edit_page_erases_the_account(): void
    {
        $admin = $this->admin();
        $player = $this->playerWithTraces('gone');
        $other = $this->playerWithTraces('stays');
        $before = $this->traces($other);

        Livewire::actingAs($admin)->test(EditUser::class, ['record' => $player->getRouteKey()])
            ->callAction('delete');

        $this->assertErased($player, $admin->id);
        $this->assertSame($before, $this->traces($other));
    }

    public function test_the_admin_bulk_delete_erases_every_selected_account(): void
    {
        $admin = $this->admin();
        $first = $this->playerWithTraces('first');
        $second = $this->playerWithTraces('second');
        $other = $this->playerWithTraces('stays');
        $before = $this->traces($other);

        Livewire::actingAs($admin)->test(ListUsers::class)
            ->callTableBulkAction('delete', [$first, $second]);

        $this->assertErased($first, $admin->id);
        $this->assertErased($second, $admin->id);
        $this->assertSame($before, $this->traces($other));
    }

    public function test_a_missing_or_foreign_avatar_does_not_stop_the_delete(): void
    {
        Storage::disk('public')->put('posters/keep.png', 'x');
        Storage::disk('public')->put('avatars/shared.png', 'x');
        $keeper = User::factory()->create(['avatar' => 'avatars/shared.png']);

        foreach ([null, '', 'avatars/', 'avatars/missing.png', 'posters/keep.png', 'avatars/../posters/keep.png', 'https://example.test/a.png', 'avatars/shared.png'] as $avatar) {
            $player = User::factory()->create(['avatar' => $avatar]);

            $this->assertTrue($player->delete(), (string) $avatar);
            $this->assertNull($player->fresh());
        }

        Storage::disk('public')->assertExists(['posters/keep.png', 'avatars/shared.png']);
        $this->assertNotNull($keeper->fresh());
    }

    public function test_photos_replaced_earlier_are_removed_unless_someone_else_uses_them(): void
    {
        $disk = Storage::disk('public');
        foreach (['avatars/01RANDOMOLD.jpg', 'avatars/01NOWSHARED.jpg', 'avatars/01CURRENT.jpg', 'posters/keep.png'] as $path) {
            $disk->put($path, 'x');
        }

        // As the admin panel does it: each new upload gets a random name.
        $player = User::factory()->create(['avatar' => 'avatars/01RANDOMOLD.jpg']);
        foreach (['posters/keep.png', 'avatars/01NOWSHARED.jpg', 'avatars/01GONE.jpg', 'avatars/01CURRENT.jpg'] as $path) {
            $player->update(['avatar' => $path]);
        }
        User::factory()->create(['avatar' => 'avatars/01NOWSHARED.jpg']);

        $player->delete();

        $disk->assertMissing(['avatars/01RANDOMOLD.jpg', 'avatars/01CURRENT.jpg']);
        $disk->assertExists(['avatars/01NOWSHARED.jpg', 'posters/keep.png']);
    }

    public function test_a_storage_failure_still_removes_the_whole_account(): void
    {
        Exceptions::fake();
        $player = $this->playerWithTraces('gone');
        Storage::shouldReceive('disk')->andThrow(new RuntimeException('disk is down'));

        $this->assertTrue($player->delete());

        $this->assertNull($player->fresh());
        $this->assertSame(0, $player->notifications()->count());
        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_a_rolled_back_delete_removes_nothing(): void
    {
        $player = $this->playerWithTraces('kept');
        $before = $this->traces($player);

        try {
            DB::transaction(function () use ($player): void {
                $player->fresh()->delete();

                throw new RuntimeException('rollback');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame($before, $this->traces($player));
    }

    public function test_a_delete_that_fails_part_way_removes_nothing(): void
    {
        $player = $this->playerWithTraces('kept');
        $before = $this->traces($player);
        User::deleted(fn () => throw new RuntimeException('after erasing'));

        try {
            $player->delete();
            $this->fail('The delete should have thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('after erasing', $e->getMessage());
        }

        $this->assertSame($before, $this->traces($player));
    }

    private function admin(): User
    {
        $this->seed(RolesSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        return $admin;
    }

    private function playerWithTraces(string $key): User
    {
        $player = User::factory()->create([
            'name' => "Name {$key}",
            'email' => "{$key}@example.test",
            'address_line1' => "Road of {$key}",
        ]);
        $avatar = "avatars/user-{$player->id}.png";
        Storage::disk('public')->put($avatar, 'x');
        Storage::disk('public')->put("avatars/user-{$player->id}.jpg", 'older');
        $player->update(['avatar' => $avatar, 'city' => "City of {$key}"]);

        // As the staff "send reset link" action does.
        activity()->performedOn($player)->withProperties(['recipient' => $player->email])->log('Sent password reset link to user');

        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(), 'type' => 'x', 'notifiable_type' => User::class,
            'notifiable_id' => $player->id, 'data' => '{}',
        ]);

        foreach (['phone', 'laptop'] as $device) {
            DB::table('sessions')->insert([
                'id' => "{$key}-{$device}", 'user_id' => $player->id, 'ip_address' => '203.0.113.1',
                'user_agent' => $device, 'payload' => '', 'last_activity' => time(),
            ]);
        }

        DB::table('password_reset_tokens')->insert(['email' => $player->email, 'token' => 'x']);

        return $player;
    }

    /**
     * @return array<int, mixed>
     */
    private function traces(User $user): array
    {
        return [
            User::query()->whereKey($user->id)->exists(),
            $user->activities()->count(),
            $user->notifications()->count(),
            DB::table('sessions')->where('user_id', $user->id)->count(),
            DB::table('password_reset_tokens')->where('email', $user->email)->count(),
            Storage::disk('public')->exists("avatars/user-{$user->id}.png"),
            Storage::disk('public')->exists("avatars/user-{$user->id}.jpg"),
        ];
    }

    private function assertErased(User $user, int $actorId): void
    {
        [$exists, $logs, $notifications, $sessions, $tokens, $avatar, $older] = $this->traces($user);

        $this->assertSame(
            [false, 1, 0, 0, 0, false, false],
            [$exists, $logs, $notifications, $sessions, $tokens, $avatar, $older],
        );

        $entry = $user->activities()->sole();
        $this->assertSame('deleted', $entry->event);
        $this->assertSame($actorId, (int) $entry->causer_id);
        $this->assertNotNull($entry->created_at);

        $stored = json_encode(DB::table('activity_log')->get());

        foreach ([$user->name, $user->email, $user->address_line1, $user->city] as $personal) {
            $this->assertStringNotContainsString($personal, $stored);
        }
    }
}
