<div wire:poll.30s="refreshNotifications" class="relative">
    <div class="dropdown dropdown-end">
        <button tabindex="0" type="button" class="btn btn-ghost btn-circle" aria-haspopup="true" aria-label="{{ $unreadCount > 0 ? 'Notifications, '.$unreadCount.' unread' : 'Notifications' }}">
            <svg class="h-5 w-5 text-neutral-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9a6 6 0 1 0-12 0v.75a8.967 8.967 0 0 1-2.31 6.022c1.733.64 3.55 1.088 5.454 1.31m5.713 0a24.255 24.255 0 0 1-5.713 0m5.713 0a3 3 0 1 1-5.713 0" />
            </svg>
            @if($unreadCount > 0)
                <x-ui.badge tone="brand" class="badge-sm absolute -right-1 -top-1 px-1.5" aria-hidden="true">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</x-ui.badge>
            @endif
        </button>
        <div tabindex="0" class="dropdown-content z-50 mt-3 w-[min(20rem,calc(100vw-5rem))] rounded-2xl bg-white p-3 shadow-warm-lg ring-1 ring-neutral-900/10">
            <div class="flex min-h-10 items-center justify-between border-b border-neutral-200 px-2 pb-1">
                <p class="font-semibold text-neutral-900">Notifications</p>
                @if($unreadCount > 0)
                    <button type="button" wire:click="markAllRead" class="cursor-pointer py-1 text-xs font-semibold text-neutral-700 underline hover:text-neutral-900">Mark all as read</button>
                @endif
            </div>
            <div class="max-h-80 overflow-y-auto py-1">
                @forelse($items as $item)
                    <button type="button" wire:key="bell-{{ $item['id'] }}" wire:click="openNotification('{{ $item['id'] }}')" class="block w-full cursor-pointer rounded-xl px-2 py-3 text-left hover:bg-neutral-100">
                        @if(! $item['read'])
                            <span class="mb-1 flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-neutral-900">
                                <span class="h-2 w-2 rounded-full bg-brand ring-1 ring-neutral-900/30" aria-hidden="true"></span>
                                New
                            </span>
                        @endif
                        <span class="block text-sm font-semibold text-neutral-900">{{ $item['title'] }}</span>
                        <span class="mt-1 block text-xs leading-relaxed text-neutral-600">{{ $item['body'] }}</span>
                        <span class="mt-1 block text-xs text-neutral-500">{{ $item['created_at'] }}</span>
                    </button>
                @empty
                    <p class="px-2 py-6 text-center text-sm text-neutral-600">You are all caught up.</p>
                @endforelse
            </div>
            <a href="{{ route('notifications.index') }}" class="mt-1 block border-t border-neutral-200 px-2 py-2 text-center text-sm font-semibold text-neutral-900 hover:underline">View all notifications</a>
        </div>
    </div>
</div>
