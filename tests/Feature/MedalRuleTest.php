<?php

namespace Tests\Feature;

use App\Filament\Resources\Challenges\Pages\ChallengeMedalStatus;
use App\Filament\Resources\Challenges\Widgets\ChallengeQuickGlance;
use App\Livewire\Dashboard;
use App\Livewire\EnrolledChallenge;
use App\Livewire\MedalRequest;
use App\Livewire\PuzzlePlayer;
use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Fulfillment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Puzzle;
use App\Models\Review;
use App\Models\Sticker;
use App\Models\User;
use App\Notifications\ChallengeCompletedNotification;
use App\Services\CommerceHierarchyService;
use Database\Seeders\RolesSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class MedalRuleTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_free_means_a_price_is_set_and_every_set_price_is_zero(): void
    {
        $cases = [
            [0, 0, true], [0, null, true], [null, 0, true],
            [null, null, false], [0, 10, false], [10, 0, false], [null, 5, false], [39.9, 9.99, false],
        ];

        foreach ($cases as [$myr, $usd, $free]) {
            $challenge = new Challenge(['price_myr' => $myr, 'price_usd' => $usd]);

            $this->assertSame($free, $challenge->isFree(), json_encode([$myr, $usd]));
            $this->assertSame(! $free, $challenge->awardsMedal());
        }
    }

    public function test_finishing_a_free_challenge_earns_the_sticker_and_no_medal(): void
    {
        Notification::fake();
        [$user, $enrollment] = $this->finish($this->free());

        $this->assertFalse($enrollment->earnsMedal());
        $this->assertSame([1, 1, 0], [Sticker::count(), Review::count(), Fulfillment::count()]);
        Notification::assertSentTo($user, ChallengeCompletedNotification::class, function ($notification) use ($user) {
            $body = $notification->toDatabase($user)['body'];
            $this->assertStringContainsString('sticker', $body);
            $this->assertStringNotContainsString('medal', $body);

            return true;
        });
    }

    public function test_the_completion_email_for_a_sticker_only_finish_mentions_no_medal(): void
    {
        $this->seed(SettingsSeeder::class);
        [$user, $enrollment] = $this->finish($this->free());

        $mail = (new ChallengeCompletedNotification($enrollment))->toMail($user);

        $this->assertStringNotContainsStringIgnoringCase('medal', $mail->subject.$mail->viewData['body']);
        $this->assertSame('View your sticker', $mail->viewData['buttonText']);

        [$payer, $paid] = $this->finish(Challenge::factory()->create());
        $mail = (new ChallengeCompletedNotification($paid))->toMail($payer);

        $this->assertStringContainsString('medal fulfilment status: pending', $mail->viewData['body']);
    }

    public function test_dashboard_and_status_page_say_sticker_earned(): void
    {
        [$user, $enrollment] = $this->finish($this->free());

        Livewire::actingAs($user)->test(Dashboard::class)
            ->assertSee('Sticker earned')
            ->assertDontSee('Claim your physical medal')
            ->assertDontSee(route('medal-request', $enrollment));

        Livewire::actingAs($user)->test(EnrolledChallenge::class, ['enrollment' => $enrollment])
            ->assertSee('Sticker earned')
            ->assertDontSee('Claim your medal')
            ->assertDontSee('Your medal')
            ->assertDontSee('Shipping address')
            ->assertDontSee(route('medal-request', $enrollment));

        Livewire::actingAs($user)->test(PuzzlePlayer::class, ['enrollment' => $enrollment])
            ->assertSet('earnsMedal', false)
            ->assertSet('medalRequestPending', false);
    }

    public function test_the_medal_request_page_sends_a_sticker_only_player_to_the_status_page(): void
    {
        [$user, $enrollment] = $this->finish($this->free());

        $this->actingAs($user)->get(route('medal-request', $enrollment))
            ->assertRedirect(route('enrollments.show', $enrollment))
            ->assertSessionHas('status', 'This free challenge earns a digital sticker only, so there is no medal to request.');

        Livewire::actingAs($user)->test(MedalRequest::class, ['enrollment' => $enrollment])
            ->set('addressLine1', '1 Road')->set('city', 'KL')->set('state', 'KL')->set('postcode', '50000')->set('country', 'Malaysia')
            ->call('requestMedal');

        $this->assertSame(0, Fulfillment::count());
    }

    public function test_admin_medal_counts_ignore_a_sticker_only_finish(): void
    {
        $this->seed(RolesSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $challenge = $this->free(['medal_stock_on_hand' => 4]);
        [, $enrollment] = $this->finish($challenge);

        app(CommerceHierarchyService::class)->syncFulfillmentForEnrollment($enrollment->fresh());

        $this->assertSame(0, Fulfillment::count());
        $this->assertSame(0, $challenge->medal_stock_reserved);

        Livewire::actingAs($admin)->test(ChallengeQuickGlance::class, ['record' => $challenge])
            ->assertSee('0 reserved by ready-to-ship fulfillments');
        Livewire::actingAs($admin)->test(ChallengeMedalStatus::class, ['record' => $challenge->getRouteKey()])
            ->assertCanNotSeeTableRecords([$enrollment]);
    }

    public function test_someone_who_paid_still_earns_the_medal(): void
    {
        $challenge = $this->free();
        [, $enrollment] = $this->finish($challenge, function (Enrollment $enrollment) use ($challenge): void {
            $order = Order::factory()->paid()->create(['user_id' => $enrollment->user_id]);
            $item = OrderItem::create([
                'order_id' => $order->id, 'item_type' => 'challenge', 'item_id' => $challenge->id,
                'name_snapshot' => $challenge->name, 'unit_price' => 19.99, 'quantity' => 1, 'line_total' => 19.99,
            ]);
            $enrollment->update(['order_item_id' => $item->id]);
        });

        $this->assertTrue($enrollment->earnsMedal());
        $this->assertSame('pending', Fulfillment::sole()->status);
    }

    public function test_an_existing_fulfillment_keeps_working(): void
    {
        [$user, $enrollment] = $this->finish($this->free(), fn (Enrollment $enrollment) => Fulfillment::create([
            'enrollment_id' => $enrollment->id, 'status' => 'pending',
        ]));

        $this->assertTrue($enrollment->earnsMedal());
        Livewire::actingAs($user)->test(Dashboard::class)->assertSee('Claim your physical medal');
        $this->actingAs($user)->get(route('medal-request', $enrollment))->assertOk();

        app(CommerceHierarchyService::class)->syncFulfillmentForEnrollment($enrollment->fresh());
        $this->assertSame('ready_to_ship', Fulfillment::sole()->status);
    }

    public function test_a_paid_challenge_still_earns_a_medal(): void
    {
        [$user, $enrollment] = $this->finish(Challenge::factory()->create());

        $this->assertTrue($enrollment->earnsMedal());
        $this->assertSame('pending', Fulfillment::sole()->status);
        Livewire::actingAs($user)->test(EnrolledChallenge::class, ['enrollment' => $enrollment])
            ->assertSee('Claim your medal')
            ->assertSee('Shipping address');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function free(array $attributes = []): Challenge
    {
        return Challenge::factory()->create(['price_myr' => 0, 'price_usd' => 0] + $attributes);
    }

    /**
     * Plays a one-puzzle challenge to the end.
     *
     * @return array{0: User, 1: Enrollment}
     */
    private function finish(Challenge $challenge, ?\Closure $before = null): array
    {
        $user = User::factory()->create();
        $puzzle = Puzzle::factory()->create();
        $challenge->puzzles()->attach($puzzle, ['sequence' => 1]);
        $enrollment = Enrollment::create([
            'user_id' => $user->id, 'challenge_id' => $challenge->id, 'status' => 'active', 'activated_at' => now(),
        ]);

        if ($before) {
            $before($enrollment);
        }

        Livewire::actingAs($user)->test(PuzzlePlayer::class, ['enrollment' => $enrollment->fresh()])
            ->call('solvePuzzle', $puzzle->id)
            ->assertSet('isComplete', true);

        return [$user, $enrollment->fresh()];
    }
}
