<?php

namespace App\Providers;

use App\Models\Enrollment;
use App\Models\Fulfillment;
use App\Models\Review;
use App\Observers\EnrollmentObserver;
use App\Observers\FulfillmentObserver;
use App\Observers\ReviewObserver;
use App\Services\MailSettings;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MailSettings::class);

        // Applied only when mail is first used, so booting (docker build,
        // config:cache, migrations) never touches the database for it.
        $this->app->resolving('mail.manager', fn () => $this->app->make(MailSettings::class)->apply());
    }

    public function boot(): void
    {
        Enrollment::observe(EnrollmentObserver::class);
        Fulfillment::observe(FulfillmentObserver::class);
        Review::observe(ReviewObserver::class);

        // The queue worker is long running: pick up saved settings per job.
        Queue::before(function (): void {
            if ($this->app->resolved('mail.manager')) {
                $this->app->make(MailSettings::class)->refresh();
            }
        });

        if (app()->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
