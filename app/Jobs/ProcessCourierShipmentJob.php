<?php

namespace App\Jobs;

use App\Models\Fulfillment;
use App\Services\Courier\EasyParcelService;
use App\Services\MedalInventoryService;
use App\Services\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessCourierShipmentJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Never retried: a second attempt could book a second real shipment.
     */
    public int $tries = 1;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public int $fulfillmentId,
    ) {}

    /**
     * How long the booking claim lasts if the worker is killed mid-job. Must
     * stay longer than the worker timeout (80s).
     */
    private const LOCK_SECONDS = 180;

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Only one job at a time may work on a fulfillment, so two jobs can
        // never both book a courier.
        $lock = Cache::lock("courier-shipment:{$this->fulfillmentId}", self::LOCK_SECONDS);

        if (! $lock->get()) {
            Log::info('ProcessCourierShipmentJob: Another job is already processing this fulfillment.', [
                'fulfillment_id' => $this->fulfillmentId,
            ]);

            return;
        }

        try {
            $this->process();
        } finally {
            $lock->release();
        }
    }

    /**
     * Read the fulfillment (only after the lock is held) and dispatch it.
     */
    protected function process(): void
    {
        $fulfillment = Fulfillment::with(['enrollment.user', 'enrollment.challenge'])->find($this->fulfillmentId);

        if (! $fulfillment) {
            Log::warning('ProcessCourierShipmentJob: Fulfillment not found.', [
                'fulfillment_id' => $this->fulfillmentId,
            ]);

            return;
        }

        if ($fulfillment->status !== 'ready_to_ship') {
            Log::info('ProcessCourierShipmentJob: Skipped, fulfillment is not ready to ship.', [
                'fulfillment_id' => $fulfillment->id,
                'status' => $fulfillment->status,
            ]);

            return;
        }

        $courier = Settings::courier();
        $provider = $courier['provider'] ?? 'none';
        $hq = Settings::defaultHq();

        if ($provider === 'none') {
            Log::info('ProcessCourierShipmentJob: Courier provider is set to none. Manual fulfillment required.', [
                'fulfillment_id' => $fulfillment->id,
            ]);

            if (blank($fulfillment->courier)) {
                $fulfillment->update(['courier' => 'manual']);
            }

            return;
        }

        if (filled($fulfillment->tracking_number)) {
            Log::warning('ProcessCourierShipmentJob: A booking or tracking number already exists, not booking again. Check the courier account, then mark it shipped, or clear the tracking number to rebook.', [
                'fulfillment_id' => $fulfillment->id,
                'courier' => $fulfillment->courier,
                'tracking_number' => $fulfillment->tracking_number,
            ]);

            return;
        }

        if (! $hq) {
            Log::warning('ProcessCourierShipmentJob: No default HQ address configured.', [
                'fulfillment_id' => $fulfillment->id,
            ]);

            return;
        }

        try {
            $result = match ($provider) {
                'easyparcel' => $this->dispatchEasyParcel($fulfillment, $courier, $hq),
                'dhl' => throw new \RuntimeException('DHL dispatch is not supported. Choose EasyParcel or None in Admin > Settings > Courier.'),
                default => throw new \InvalidArgumentException("Unsupported courier provider: {$provider}"),
            };

            DB::transaction(function () use ($fulfillment, $provider, $result): void {
                $fulfillment->update([
                    'courier' => $provider,
                    'tracking_number' => $result['tracking_number'] ?? null,
                    'tracking_url' => $result['tracking_url'] ?? null,
                    'shipped_at' => now(),
                    'status' => 'shipped',
                ]);

                $challenge = $fulfillment->enrollment?->challenge;

                if ($challenge) {
                    app(MedalInventoryService::class)
                        ->decrementForShipment($challenge, $fulfillment);
                }
            });

            Log::info('ProcessCourierShipmentJob: Shipment dispatched.', [
                'fulfillment_id' => $fulfillment->id,
                'provider' => $provider,
                'tracking_number' => $result['tracking_number'] ?? null,
                'order_number' => $result['order_number'] ?? null,
            ]);
        } catch (Throwable $e) {
            Log::error('ProcessCourierShipmentJob: Failed to dispatch shipment.', [
                'fulfillment_id' => $fulfillment->id,
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Dispatch a shipment via EasyParcel.
     *
     * @return array<string, mixed>
     */
    protected function dispatchEasyParcel(Fulfillment $fulfillment, array $courier, array $hq): array
    {
        $apiKey = $courier['api_key'] ?? '';

        if (blank($apiKey)) {
            throw new \RuntimeException('EasyParcel API key is not configured.');
        }

        $service = new EasyParcelService($apiKey, (bool) ($courier['sandbox_mode'] ?? false));

        $user = $fulfillment->enrollment?->user;
        $challenge = $fulfillment->enrollment?->challenge;
        $fallbackPhone = $courier['fallback_phone'] ?? '';

        $toAddress = $this->normalizeAddress(
            $fulfillment->address_snapshot ?? ($user ? $user->addressSnapshot() : [])
        );
        $toAddress['name'] = $user?->name ?? 'Recipient';
        $toAddress['email'] = $user?->email ?? '';
        $toAddress['phone'] = filled($toAddress['phone']) ? $toAddress['phone'] : $fallbackPhone;

        $fromAddress = $this->normalizeAddress($hq);
        $fromAddress['name'] = $hq['contact_name'] ?? ($hq['name'] ?? 'Sender');
        $fromAddress['email'] = $hq['email'] ?? '';
        $fromAddress['phone'] = filled($hq['phone'] ?? '') ? $hq['phone'] : $fallbackPhone;

        if (blank($toAddress['phone'])) {
            Log::warning('ProcessCourierShipmentJob: Recipient phone is missing. EasyParcel may reject the order.', [
                'fulfillment_id' => $fulfillment->id,
            ]);
        }

        $package = [
            'weight' => $challenge?->medal_weight ?? ($courier['parcel_weight'] ?? 0.5),
            'length' => $challenge?->medal_length ?? ($courier['parcel_length'] ?? 10),
            'width' => $challenge?->medal_width ?? ($courier['parcel_width'] ?? 10),
            'height' => $challenge?->medal_height ?? ($courier['parcel_height'] ?? 5),
            'content' => $courier['parcel_content'] ?? 'Chess medal',
            'value' => $courier['parcel_value'] ?? 0,
            'collect_date' => $courier['collect_date'] ?? now()->toDateString(),
        ];

        $serviceId = $courier['easyparcel_service_id'] ?? '';

        if (blank($serviceId)) {
            $ratesResponse = $service->getRates($fromAddress, $toAddress, $package);
            $rates = $ratesResponse['result'][0]['rates'] ?? [];
            $selectedRate = $service->selectPickupService($rates);

            if (! $selectedRate) {
                throw new \RuntimeException('No pickup service available for this route.');
            }

            $serviceId = $selectedRate['service_id'];
        }

        $reference = 'FUL-'.$fulfillment->id;

        $submitResponse = $service->submitOrder($fromAddress, $toAddress, $package, [
            'service_id' => $serviceId,
            'reference' => $reference,
            'sms' => false,
        ]);

        $submitResult = $submitResponse['result'][0] ?? null;

        if (($submitResponse['api_status'] ?? '') !== 'Success' || ! $submitResult || ($submitResult['status'] ?? '') !== 'Success') {
            throw new \RuntimeException(
                'EasyParcel submit order failed: '.
                ($submitResult['remarks'] ?? ($submitResponse['error_remark'] ?? 'Unknown error'))
            );
        }

        $orderNumber = $submitResult['order_number'];
        $parcelNumber = $submitResult['parcel_number'];

        $trackingNumber = $parcelNumber;
        $trackingUrl = 'https://www.easyparcel.com/en-my/tracking/?no='.$parcelNumber;

        // Record the booking before paying: if this job dies from here on, a
        // later run sees it and does not submit a second order.
        $fulfillment->update([
            'courier' => 'easyparcel',
            'tracking_number' => $parcelNumber ?: $orderNumber,
            'tracking_url' => $trackingUrl,
        ]);

        Log::info('ProcessCourierShipmentJob: EasyParcel order submitted.', [
            'fulfillment_id' => $fulfillment->id,
            'order_number' => $orderNumber,
            'parcel_number' => $parcelNumber,
        ]);

        if ((bool) ($courier['auto_pay'] ?? false)) {
            $payResponse = $service->payOrder($orderNumber);
            $payResult = $payResponse['result'][0] ?? null;

            if ($payResult && ($payResult['messagenow'] ?? '') === 'Fully Paid') {
                $parcel = $payResult['parcel'][0] ?? [];
                $trackingNumber = $parcel['awb'] ?? $parcelNumber;
                $trackingUrl = $parcel['tracking_url'] ?? $trackingUrl;
            } else {
                Log::warning('ProcessCourierShipmentJob: EasyParcel order not paid.', [
                    'fulfillment_id' => $fulfillment->id,
                    'order_number' => $orderNumber,
                    'message' => $payResult['messagenow'] ?? ($payResponse['error_remark'] ?? 'Unknown'),
                ]);
            }
        }

        return [
            'tracking_number' => $trackingNumber,
            'tracking_url' => $trackingUrl,
            'order_number' => $orderNumber,
            'parcel_number' => $parcelNumber,
            'service_id' => $serviceId,
        ];
    }

    /**
     * Normalize an address array to use consistent keys.
     *
     * @param  array<string, mixed>  $address
     * @return array<string, mixed>
     */
    protected function normalizeAddress(array $address): array
    {
        return [
            'name' => $address['name'] ?? ($address['contact_name'] ?? ''),
            'company' => $address['company'] ?? '',
            'phone' => $address['phone'] ?? ($address['mobile'] ?? ($address['contact'] ?? '')),
            'email' => $address['email'] ?? '',
            'address_line1' => $address['address_line1'] ?? ($address['addr1'] ?? ''),
            'address_line2' => $address['address_line2'] ?? ($address['addr2'] ?? ''),
            'city' => $address['city'] ?? '',
            'state' => $address['state'] ?? '',
            'postcode' => $address['postcode'] ?? ($address['postal_code'] ?? ($address['zip'] ?? '')),
            'country' => $address['country'] ?? 'MY',
        ];
    }
}
