<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Applies the SMTP settings saved in the admin panel to the mail config.
 */
class MailSettings
{
    /**
     * The mail config as loaded from the environment, restored when the saved
     * settings no longer select SMTP (the queue worker is long running).
     *
     * @var array<string, mixed>|null
     */
    private ?array $original = null;

    public function apply(): void
    {
        $this->original ??= [
            'mail.default' => config('mail.default'),
            'mail.mailers.smtp' => config('mail.mailers.smtp'),
            'mail.from' => config('mail.from'),
        ];

        try {
            $smtp = Settings::smtp();
        } catch (Throwable $e) {
            // No database or settings table yet. The message is not logged, so
            // nothing sensitive can end up in the log.
            Log::warning('Saved mail settings could not be read.', ['exception' => $e::class]);

            return;
        }

        config($this->original);

        if (($smtp['driver'] ?? null) !== 'smtp' || blank($smtp['host'] ?? null)) {
            return;
        }

        // Same meaning as the test email on the Settings page: 'ssl' is implicit
        // TLS, 'tls' is STARTTLS (implicit on port 465), anything else is plain.
        $encryption = $smtp['encryption'] ?? '';

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => array_merge($this->original['mail.mailers.smtp'] ?? [], [
                'transport' => 'smtp',
                'url' => null,
                'scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
                'auto_tls' => $encryption === 'tls',
                'host' => $smtp['host'],
                'port' => (int) ($smtp['port'] ?? 587),
                'username' => filled($smtp['username'] ?? null) ? $smtp['username'] : null,
                'password' => filled($smtp['password'] ?? null) ? $smtp['password'] : null,
            ]),
        ]);

        if (filled($smtp['from_address'] ?? null)) {
            config(['mail.from' => [
                'address' => $smtp['from_address'],
                'name' => filled($smtp['from_name'] ?? null) ? $smtp['from_name'] : config('app.name'),
            ]]);
        }
    }

    /**
     * Re-read the settings and drop mailers built from the old config.
     */
    public function refresh(): void
    {
        $this->apply();

        app('mail.manager')->forgetMailers();
        app()->forgetInstance('mailer');
    }
}
