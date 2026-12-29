<?php

namespace Tests\Feature;

use App\Filament\Pages\FulfillmentQueue;
use App\Jobs\ProcessCourierShipmentJob;
use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Fulfillment;
use App\Models\User;
use App\Services\Settings;
use Database\Seeders\RolesSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class CourierDispatchTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Notification::fake();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function fulfillment(array $attributes = []): Fulfillment
    {
        $enrollment = Enrollment::create([
            'user_id' => User::factory()->create()->id,
            'challenge_id' => Challenge::factory()->create()->id,
            'status' => 'completed',
        ]);

        return Fulfillment::create([
            'enrollment_id' => $enrollment->id,
            'status' => 'ready_to_ship',
            ...$attributes,
        ]);
    }

    private function useCourier(string $provider, bool $autoPay = false): void
    {
        Settings::set('courier', [
            'provider' => $provider,
            'api_key' => 'test-key',
            'easyparcel_service_id' => 'EP-TEST',
            'auto_pay' => $autoPay,
            'parcel_weight' => 0.5,
        ]);
        Settings::set('hq_addresses', [['name' => 'HQ', 'address_line1' => '1 Jalan Satu', 'city' => 'Shah Alam', 'state' => 'Selangor', 'postcode' => '40000', 'country' => 'MY', 'is_default' => true]]);
    }

    private function run_job(Fulfillment $fulfillment): void
    {
        (new ProcessCourierShipmentJob($fulfillment->id))->handle();
    }

    private function submitResponse(): array
    {
        return [
            'api_status' => 'Success',
            'result' => [['status' => 'Success', 'order_number' => 'EI-1', 'parcel_number' => 'EP-PARCEL-1']],
        ];
    }

    public function test_stale_job_leaves_a_shipped_fulfillment_untouched(): void
    {
        foreach (['none', 'easyparcel'] as $provider) {
            $this->useCourier($provider);
            Http::fake();

            $fulfillment = $this->fulfillment([
                'status' => 'shipped',
                'courier' => 'easyparcel',
                'tracking_number' => 'ABC',
            ]);
            $before = $fulfillment->fresh()->getAttributes();

            $this->run_job($fulfillment);

            $this->assertSame($before, $fulfillment->fresh()->getAttributes(), $provider);
            Http::assertNothingSent();
        }
    }

    public function test_manual_provider_does_not_overwrite_the_courier_or_renotify(): void
    {
        $this->useCourier('none');
        $fulfillment = $this->fulfillment(['courier' => 'PosLaju']);
        Notification::fake();

        $this->run_job($fulfillment);

        $this->assertSame('PosLaju', $fulfillment->fresh()->courier);
        Notification::assertNothingSent();
    }

    public function test_job_does_nothing_while_another_holds_the_claim(): void
    {
        $this->useCourier('easyparcel');
        Http::fake();
        $fulfillment = $this->fulfillment();
        $lock = Cache::lock("courier-shipment:{$fulfillment->id}", 60);
        $this->assertTrue($lock->get());

        $this->run_job($fulfillment);

        Http::assertNothingSent();
        $this->assertSame('ready_to_ship', $fulfillment->fresh()->status);
        $lock->release();
    }

    public function test_second_job_does_not_book_again(): void
    {
        $this->useCourier('easyparcel');
        Http::fake(['*EPSubmitOrderBulk*' => Http::response($this->submitResponse())]);
        $fulfillment = $this->fulfillment();

        $this->run_job($fulfillment);
        $this->run_job($fulfillment);

        Http::assertSentCount(1);
        $this->assertSame('shipped', $fulfillment->fresh()->status);
        $this->assertSame('EP-PARCEL-1', $fulfillment->fresh()->tracking_number);
    }

    public function test_booking_is_kept_and_not_repeated_when_payment_fails(): void
    {
        $this->useCourier('easyparcel', autoPay: true);
        Http::fake([
            '*EPSubmitOrderBulk*' => Http::response($this->submitResponse()),
            '*EPPayOrderBulk*' => Http::failedConnection(),
        ]);
        $fulfillment = $this->fulfillment();

        try {
            $this->run_job($fulfillment);
            $this->fail('Expected the payment call to fail.');
        } catch (ConnectionException) {
        }

        $fulfillment->refresh();
        $this->assertSame('ready_to_ship', $fulfillment->status);
        $this->assertSame('easyparcel', $fulfillment->courier);
        $this->assertSame('EP-PARCEL-1', $fulfillment->tracking_number);

        Http::fake();
        $sent = count(Http::recorded());

        $this->run_job($fulfillment);

        $this->assertCount($sent, Http::recorded());
    }

    public function test_dhl_does_not_ship(): void
    {
        $this->useCourier('dhl');
        Http::fake();
        $fulfillment = $this->fulfillment();
        $before = $fulfillment->fresh()->getAttributes();

        try {
            $this->run_job($fulfillment);
            $this->fail('Expected DHL dispatch to fail.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('DHL dispatch is not supported', $e->getMessage());
        }

        $this->assertSame($before, $fulfillment->fresh()->getAttributes());
        Http::assertNothingSent();
    }

    public function test_settings_page_saves_when_dhl_is_still_stored(): void
    {
        $this->seed(RolesSeeder::class);
        $this->seed(SettingsSeeder::class);
        $this->useCourier('dhl');
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        Livewire::actingAs($admin)
            ->test(\App\Filament\Pages\Settings::class)
            ->assertSet('data.courier.provider', 'none')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('none', Settings::courier()['provider']);
    }

    public function test_queue_dispatches_only_ready_rows(): void
    {
        $this->seed(RolesSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $ready = $this->fulfillment();
        $shipped = $this->fulfillment(['status' => 'shipped']);
        Queue::fake();

        Livewire::actingAs($admin)
            ->test(FulfillmentQueue::class)
            ->assertTableActionVisible('dispatchShipment', $ready)
            ->assertTableActionHidden('dispatchShipment', $shipped)
            ->callTableBulkAction('dispatchSelected', [$ready, $shipped])
            ->assertHasNoErrors()
            ->assertNotified('Shipments queued');

        Queue::assertPushed(ProcessCourierShipmentJob::class, 1);
        Queue::assertPushed(ProcessCourierShipmentJob::class, fn (ProcessCourierShipmentJob $job): bool => $job->fulfillmentId === $ready->id);
    }
}
