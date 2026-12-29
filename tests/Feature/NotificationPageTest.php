<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ChallengeCompletedNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationPageTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_real_page_shows_notifications_and_marks_them_all_read(): void
    {
        $user = User::factory()->create();

        $notification = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => ChallengeCompletedNotification::class,
            'data' => ['title' => 'You finished the Knight Fork challenge', 'body' => 'Request your medal.'],
        ]);

        $response = $this->actingAs($user)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('You finished the Knight Fork challenge')
            ->assertSee('Mark all as read');

        // Press the button the way the browser would: post the page's own snapshot back.
        preg_match_all('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);

        $snapshot = collect($matches[1])
            ->map(fn (string $value): string => html_entity_decode($value, ENT_QUOTES))
            ->first(fn (string $value): bool => str_contains($value, '"paginators"'));

        $this->assertNotNull($snapshot, 'The notifications component is not on the page.');

        $this->postJson(Livewire::getUpdateUri(), ['components' => [[
            'snapshot' => $snapshot,
            'updates' => (object) [],
            'calls' => [['path' => '', 'method' => 'markAllRead', 'params' => []]],
        ]]], ['X-Livewire' => 'true'])->assertOk();

        $this->assertNotNull($notification->fresh()->read_at);
    }
}
