<?php

namespace Tests\Feature;

use App\Jobs\ProcessCourierShipmentJob;
use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\User;
use App\Notifications\EnrollmentActivatedNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class QueueRetryTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_each_notification_channel_is_queued_separately_with_retries(): void
    {
        $user = User::factory()->create();
        $enrollment = Enrollment::create([
            'user_id' => $user->id,
            'challenge_id' => Challenge::factory()->create()->id,
            'status' => 'active',
            'activated_at' => now(),
        ]);

        Queue::fake();

        $user->notify(new EnrollmentActivatedNotification($enrollment));

        $jobs = Queue::pushed(SendQueuedNotifications::class);

        $this->assertEqualsCanonicalizing(
            [['database'], ['mail']],
            $jobs->map(fn (SendQueuedNotifications $job): array => $job->channels)->all(),
        );

        foreach ($jobs as $job) {
            $this->assertSame(3, $job->tries);
            $this->assertSame([60, 300], $job->backoff());
        }
    }

    public function test_courier_shipment_job_is_never_retried(): void
    {
        Queue::fake();

        ProcessCourierShipmentJob::dispatch(1);

        Queue::assertPushed(ProcessCourierShipmentJob::class, fn (ProcessCourierShipmentJob $job): bool => $job->tries === 1);
    }
}
