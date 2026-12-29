<?php

namespace App\Notifications;

use App\Models\User;
use App\Services\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

abstract class LifecycleNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Retried here because the production worker runs with --tries=1. Each
     * channel is its own queued job, so a mail retry never repeats the database entry.
     */
    public int $tries = 3;

    /**
     * Seconds to wait before each retry, so mail survives a brief outage.
     *
     * @var array<int, int>
     */
    public array $backoff = [60, 300];

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        protected array $data,
        protected string $preferenceKey,
        protected string $templateKey,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        if (! $notifiable instanceof User) {
            return ['database'];
        }

        return array_values(array_filter(
            ['database', 'mail'],
            fn (string $channel): bool => $notifiable->wantsNotification($this->preferenceKey, $channel),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return collect($this->data)
            ->except('replacements', 'button_text')
            ->all();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $template = Settings::emailTemplate($this->templateKey);
        $replacements = array_merge([
            '{{platform_name}}' => config('app.name', 'Chess Puzzle Challenge'),
        ], $this->data['replacements'] ?? []);

        $replace = fn (mixed $value): string => str_replace(
            array_keys($replacements),
            array_values($replacements),
            (string) $value,
        );

        return (new MailMessage)
            ->subject($replace($template['subject'] ?? $this->data['title']))
            ->view('mail.lifecycle-notification', [
                'title' => $replace($template['title'] ?? $this->data['title']),
                'body' => $replace($template['body'] ?? $this->data['body']),
                'buttonText' => $replace($template['button_text'] ?? $this->data['button_text'] ?? ''),
                'url' => $this->data['url'] ?? url('/dashboard'),
            ]);
    }
}
