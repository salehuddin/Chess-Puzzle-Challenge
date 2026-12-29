<x-slot name="title">Notifications — Chess Puzzle Challenge</x-slot>

<div class="mx-auto max-w-3xl">
    <x-ui.page-header title="Notifications" eyebrow="Your account" subtitle="Updates about your challenges, medals, and reviews.">
        @if($hasUnread)
            <x-slot:actions>
                <button type="button" wire:click="markAllRead" class="btn btn-outline">Mark all as read</button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <div class="space-y-3">
        @forelse($notifications as $notification)
            <x-ui.card wire:key="notification-{{ $notification->id }}" class="p-5">
                @if(! $notification->read())
                    <p class="mb-2 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-neutral-900">
                        <span class="h-2.5 w-2.5 rounded-full bg-brand ring-1 ring-neutral-900/30" aria-hidden="true"></span>
                        New
                    </p>
                @endif

                <h2 class="font-semibold text-neutral-900">{{ data_get($notification->data, 'title', 'Notification') }}</h2>
                <p class="mt-1 text-sm leading-relaxed text-neutral-600">{{ data_get($notification->data, 'body') }}</p>
                <p class="mt-2 text-xs text-neutral-500">{{ $notification->created_at?->diffForHumans() }}</p>

                @if(data_get($notification->data, 'url') || ! $notification->read())
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        @if(data_get($notification->data, 'url'))
                            {{-- .prevent: mark as read first, then the component redirects. --}}
                            <a href="{{ data_get($notification->data, 'url') }}" wire:click.prevent="open('{{ $notification->id }}')" class="btn btn-outline">Open update</a>
                        @endif
                        @if(! $notification->read())
                            <button type="button" wire:click="markRead('{{ $notification->id }}')" class="btn btn-ghost">Mark read</button>
                        @endif
                    </div>
                @endif
            </x-ui.card>
        @empty
            <x-ui.empty-state title="You are all caught up" icon="✓">
                Updates about your challenges, medals and reviews will show here.
            </x-ui.empty-state>
        @endforelse
    </div>

    <div class="mt-6">{{ $notifications->links('livewire.notification-pagination') }}</div>
</div>
