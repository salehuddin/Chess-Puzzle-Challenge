<?php

namespace Tests\Feature;

use App\Livewire\NotificationBell;
use App\Livewire\NotificationCenter;
use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Fulfillment;
use App\Models\Order;
use App\Models\User;
use App\Notifications\ChallengeCompletedNotification;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AccountFlowPagesTest extends TestCase
{
    use RefreshDatabase;

    private function checkoutHtml(bool $sandbox, string $currency): string
    {
        Settings::set('payments', ['sandbox_mode' => $sandbox]);

        $order = Order::factory()->create(['currency' => $currency, 'total_amount' => 79.9]);

        return $this->actingAs($order->user)
            ->get(route('checkout.show', $order))
            ->assertOk()
            ->getContent();
    }

    public function test_checkout_shows_the_order_currency_and_pay_button_in_sandbox(): void
    {
        $html = $this->checkoutHtml(true, 'MYR');

        $this->assertStringContainsString('RM 79.90', $html);
        $this->assertStringNotContainsString('USD', $html);
        $this->assertStringContainsString('Test mode', $html);
        $this->assertStringContainsString('with sandbox', $html);
    }

    public function test_checkout_has_no_pay_button_when_sandbox_is_off(): void
    {
        $html = $this->checkoutHtml(false, 'USD');

        $this->assertStringContainsString('USD 79.90', $html);
        $this->assertStringContainsString('payment isn\'t open yet. Your order is saved.', $html);
        $this->assertStringNotContainsString('with sandbox', $html);
        $this->assertStringNotContainsString('/pay"', $html);
    }

    private function notify(User $user, bool $read = false): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => ChallengeCompletedNotification::class,
            'data' => ['title' => 'Finished', 'body' => 'Well done.', 'url' => url('/dashboard')],
            'read_at' => $read ? now() : null,
        ]);
    }

    public function test_notification_centre_unread_and_read_states(): void
    {
        $user = User::factory()->create();
        $notification = $this->notify($user);

        $component = Livewire::actingAs($user)->test(NotificationCenter::class)
            ->assertSee('New')
            ->assertSee('Mark all as read')
            ->call('open', $notification->id)
            ->assertRedirect(url('/dashboard'));

        $this->assertNotNull($notification->fresh()->read_at);

        Livewire::actingAs($user)->test(NotificationCenter::class)
            ->assertDontSee('Mark all as read')
            ->assertDontSee('Mark read')
            ->assertSee('Open update');
    }

    public function test_marking_read_tells_the_bell_to_refresh(): void
    {
        $user = User::factory()->create();
        $notification = $this->notify($user);

        $bell = Livewire::actingAs($user)->test(NotificationBell::class)->assertSet('unreadCount', 1);

        Livewire::actingAs($user)->test(NotificationCenter::class)
            ->call('markRead', $notification->id)
            ->assertDispatched('notifications-updated')
            ->call('markAllRead')
            ->assertDispatched('notifications-updated');

        $bell->dispatch('notifications-updated')->assertSet('unreadCount', 0);
    }

    public function test_a_player_cannot_open_another_players_notification(): void
    {
        $notification = $this->notify(User::factory()->create());

        Livewire::actingAs(User::factory()->create())->test(NotificationCenter::class)
            ->call('open', $notification->id)
            ->assertNoRedirect();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_bell_is_named_with_the_unread_count_on_public_pages(): void
    {
        $user = User::factory()->create();
        $this->notify($user);
        $this->notify($user, read: true);

        foreach (['/', '/challenges'] as $url) {
            $this->actingAs($user)->get($url)
                ->assertOk()
                ->assertSee('aria-label="Notifications, 1 unread"', false);
        }

        $this->actingAs(User::factory()->create())->get('/challenges')
            ->assertSee('aria-label="Notifications"', false);
    }

    public function test_bell_reloads_the_page_after_logout_instead_of_failing(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $html = $this->get('/challenges')->assertOk()->getContent();
        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);
        $snapshot = collect($matches[1])
            ->map(fn (string $value): string => html_entity_decode($value, ENT_QUOTES))
            ->first(fn (string $value): bool => str_contains($value, '"name":"notification-bell"'));
        $this->assertNotNull($snapshot);

        $this->post('/logout');
        $this->app['auth']->forgetGuards();
        $this->assertGuest();

        $calls = [
            ['refreshNotifications', []],
            ['markAllRead', []],
            ['openNotification', [(string) Str::uuid()]],
        ];

        foreach ($calls as [$method, $params]) {
            $response = $this->postJson(Livewire::getUpdateUri(), ['components' => [[
                'snapshot' => $snapshot,
                'updates' => (object) [],
                'calls' => [['path' => '', 'method' => $method, 'params' => $params]],
            ]]], ['X-Livewire' => 'true'])->assertOk();

            $this->assertStringContainsString('window.location.reload()', $response->getContent());
        }

        $this->get('/challenges')->assertOk()->assertDontSee('notification-bell');
    }

    public function test_medal_request_and_profile_fields_are_labelled(): void
    {
        $user = User::factory()->create();
        $enrollment = Enrollment::create([
            'user_id' => $user->id,
            'challenge_id' => Challenge::factory()->create()->id,
            'status' => 'completed',
            'completed_at' => now(),
        ]);
        Fulfillment::create(['enrollment_id' => $enrollment->id, 'status' => 'pending']);

        $medal = $this->actingAs($user)->get(route('medal-request', $enrollment))->assertOk();

        foreach (['addressLine1', 'addressLine2', 'city', 'state', 'postcode', 'country'] as $field) {
            $medal->assertSee('for="'.$field.'"', false)->assertSee('id="'.$field.'"', false);
        }

        $profile = $this->actingAs($user)->get(route('profile.edit'))->assertOk()
            ->assertSee('for="avatar_photo"', false)
            ->assertSee('id="avatar_photo"', false);

        foreach (User::playerNotificationTypes() as $label) {
            $profile->assertSee('aria-label="'.e($label).' in account"', false)
                ->assertSee('aria-label="'.e($label).' by email"', false);
        }
    }
}
