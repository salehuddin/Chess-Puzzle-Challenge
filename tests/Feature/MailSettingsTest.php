<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MailSettings;
use App\Services\Settings;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Tests\TestCase;

class MailSettingsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function saveSmtp(array $overrides = []): void
    {
        Settings::set('smtp', [
            'driver' => 'smtp',
            'host' => 'mail.example.test',
            'port' => 465,
            'username' => 'sender',
            'password' => 'secret-pass',
            'encryption' => 'tls',
            'from_address' => 'noreply@example.test',
            'from_name' => 'Chess',
            ...$overrides,
        ]);
    }

    /**
     * config:cache boots a fresh app and writes its config to disk, so booting
     * must not apply the saved settings (and their password).
     */
    public function test_booting_does_not_resolve_the_mailer(): void
    {
        $this->refreshApplication();

        $this->assertFalse($this->app->resolved('mail.manager'));
    }

    public function test_saved_smtp_settings_are_used_when_mail_is_resolved(): void
    {
        $this->saveSmtp();
        $this->app->forgetInstance('mail.manager');
        Mail::clearResolvedInstances();

        $mailer = Mail::mailer();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('noreply@example.test', config('mail.from.address'));
        $this->assertSame('secret-pass', config('mail.mailers.smtp.password'));

        $transport = $mailer->getSymfonyTransport();
        $this->assertInstanceOf(EsmtpTransport::class, $transport);
        $this->assertSame('smtps://mail.example.test', (string) $transport);
        $this->assertSame('sender', $transport->getUsername());
    }

    public function test_port_587_with_tls_starts_plain_and_upgrades(): void
    {
        $this->saveSmtp(['port' => 587]);

        app(MailSettings::class)->refresh();

        $transport = Mail::mailer()->getSymfonyTransport();
        $this->assertSame('smtp://mail.example.test:587', (string) $transport);
        $this->assertTrue($transport->isAutoTls());
    }

    public function test_queue_jobs_pick_up_changed_settings_without_a_restart(): void
    {
        $default = config('mail.default');
        Mail::mailer();

        $this->saveSmtp();
        event(new JobProcessing('database', $this->createStub(Job::class)));

        $this->assertInstanceOf(EsmtpTransport::class, Mail::mailer()->getSymfonyTransport());

        $this->saveSmtp(['driver' => 'log']);
        event(new JobProcessing('database', $this->createStub(Job::class)));

        $this->assertSame($default, config('mail.default'));
        $this->assertNotInstanceOf(EsmtpTransport::class, Mail::mailer()->getSymfonyTransport());
    }

    public function test_log_driver_or_blank_host_leaves_the_environment_config(): void
    {
        $original = [config('mail.default'), config('mail.mailers.smtp'), config('mail.from')];

        foreach ([['driver' => 'log'], ['host' => '']] as $overrides) {
            $this->saveSmtp($overrides);

            app(MailSettings::class)->refresh();

            $this->assertSame($original, [config('mail.default'), config('mail.mailers.smtp'), config('mail.from')]);
        }
    }

    public function test_missing_settings_table_is_ignored(): void
    {
        $default = config('mail.default');
        Settings::flush();
        Schema::drop('settings');

        app(MailSettings::class)->refresh();

        $this->assertSame($default, config('mail.default'));
    }

    public function test_password_reset_uses_the_saved_smtp_mailer(): void
    {
        $this->saveSmtp();
        $user = User::factory()->create();
        $this->app->forgetInstance('mail.manager');
        Mail::clearResolvedInstances();
        Notification::clearResolvedInstances();

        $used = null;
        Mail::extend('smtp', function (array $config) use (&$used) {
            $used = $config;

            return new ArrayTransport;
        });

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();

        $this->assertSame('mail.example.test', $used['host'] ?? null);
    }
}
