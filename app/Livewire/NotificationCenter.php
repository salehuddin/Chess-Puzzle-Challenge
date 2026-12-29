<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

class NotificationCenter extends Component
{
    use WithPagination;

    #[Layout('layouts.app')]
    public function render()
    {
        $notifications = auth()->user()
            ->notifications()
            ->whereIn('type', $this->playerNotificationClasses())
            ->latest()
            ->paginate(20);

        $hasUnread = auth()->user()
            ->unreadNotifications()
            ->whereIn('type', $this->playerNotificationClasses())
            ->exists();

        return view('livewire.notification-center', compact('notifications', 'hasUnread'));
    }

    /** Mark a notification as read, then follow its link. */
    public function open(string $id): void
    {
        $notification = auth()->user()->notifications()->find($id);

        if (! $notification instanceof DatabaseNotification || ! in_array($notification->type, $this->playerNotificationClasses(), true)) {
            return;
        }

        $notification->markAsRead();
        $this->redirect(data_get($notification->data, 'url', route('notifications.index')));
    }

    public function markRead(string $id): void
    {
        $notification = auth()->user()->notifications()->find($id);

        if ($notification instanceof DatabaseNotification && in_array($notification->type, $this->playerNotificationClasses(), true)) {
            $notification->markAsRead();
            $this->dispatch('notifications-updated');
        }
    }

    public function markAllRead(): void
    {
        auth()->user()->unreadNotifications()->whereIn('type', $this->playerNotificationClasses())->update(['read_at' => now()]);
        $this->dispatch('notifications-updated');
    }

    /** @return array<int, class-string> */
    private function playerNotificationClasses(): array
    {
        return array_map(
            fn (string $type): string => 'App\\Notifications\\'.str_replace(' ', '', ucwords(str_replace('_', ' ', $type))).'Notification',
            array_keys(User::playerNotificationTypes()),
        );
    }
}
