@props(['hasReviews' => false])

@php
    $user = auth()->user();

    if ($user) {
        $links = [
            ['My challenges', route('dashboard'), request()->routeIs('dashboard')],
            ['Browse', url('/challenges'), request()->is('challenges*')],
            ['Hall of Fame', route('hall-of-fame'), request()->routeIs('hall-of-fame')],
        ];

        if ($user->isStaff()) {
            $links[] = ['Docs', route('docs.index'), request()->routeIs('docs.*')];
        }

        $stickerCount = $user->stickersCount();
        $avatar = $user->avatar ? \Illuminate\Support\Facades\Storage::url($user->avatar) : null;
    } else {
        $links = [
            ['Challenges', url('/challenges'), request()->is('challenges*')],
            ['Bundles', url('/challenges#bundles'), false],
            ['How it works', url('/#how-it-works'), false],
            ['FAQ', url('/#faq'), false],
        ];

        if ($hasReviews) {
            $links[] = ['Reviews', '#testimonials', false];
        }
    }
@endphp

<header
    data-site-header
    x-data="{ open: false }"
    @keydown.escape.window="if (open) { open = false; $refs.menuButton.focus() }"
    {{ $attributes->class('sticky top-0 z-50 border-b border-neutral-200 bg-white') }}
>
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-2 px-4 sm:px-6 lg:px-8">
        <x-ui.logo />

        <nav class="hidden items-center gap-6 lg:flex" aria-label="Main">
            @foreach ($links as [$label, $href, $active])
                <x-nav-link :href="$href" :active="$active">{{ $label }}</x-nav-link>
            @endforeach
        </nav>

        <div class="flex items-center gap-2">
            @auth
                <span class="hidden sm:inline-flex" title="Stickers earned">
                    <x-ui.badge tone="brand"><span aria-hidden="true">✦</span>{{ $stickerCount }}<span class="sr-only">stickers earned</span></x-ui.badge>
                </span>

                @livewire('notification-bell')

                <div class="hidden lg:block">
                    <x-dropdown width="56">
                        <x-slot name="trigger">
                            <button type="button" class="flex min-h-10 cursor-pointer items-center gap-2 rounded-full border border-neutral-300 py-1 pl-1.5 pr-3 hover:bg-neutral-100" :aria-expanded="open">
                                @if ($avatar)
                                    <img src="{{ $avatar }}" alt="" class="h-7 w-7 rounded-full object-cover">
                                @else
                                    <span class="grid h-7 w-7 place-items-center rounded-full bg-neutral-900 text-sm font-bold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                @endif
                                <span class="max-w-24 truncate text-sm font-medium text-neutral-700">{{ $user->name }}</span>
                                <svg class="h-3.5 w-3.5 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <div class="mb-1 border-b border-neutral-200 px-3 py-2">
                                <p class="text-xs font-bold uppercase tracking-wider text-neutral-500">Signed in as</p>
                                <p class="truncate text-sm font-semibold text-neutral-900">{{ $user->email }}</p>
                            </div>
                            <x-dropdown-link :href="route('profile.edit')">Profile &amp; address</x-dropdown-link>
                            <x-dropdown-link :href="route('dashboard')">Dashboard</x-dropdown-link>
                            <x-dropdown-link :href="route('notifications.index')">Notifications</x-dropdown-link>
                            @if ($user->isPubliclyViewable())
                                <x-dropdown-link :href="route('profile.show', $user->username)" target="_blank">Public profile</x-dropdown-link>
                            @endif
                            <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-neutral-200 pt-1">
                                @csrf
                                <button type="submit" class="flex min-h-10 w-full cursor-pointer items-center rounded-lg px-3 text-sm font-medium text-error hover:bg-error/10">Log out</button>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn btn-ghost hidden sm:inline-flex">Log in</a>
                <a href="{{ route('register') }}" class="btn btn-primary">Get started</a>
            @endauth

            <button
                type="button"
                x-ref="menuButton"
                @click="open = ! open"
                class="btn btn-ghost btn-square lg:hidden"
                aria-controls="site-menu"
                aria-expanded="false"
                :aria-expanded="open.toString()"
                aria-label="Menu"
            >
                <svg x-show="! open" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                <svg x-show="open" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </div>

    <div id="site-menu" x-show="open" x-cloak @click="if ($event.target.closest('a')) open = false" class="max-h-[calc(100dvh-4rem)] overflow-y-auto border-t border-neutral-200 bg-white px-4 py-3 lg:hidden">
        <nav class="space-y-1" aria-label="Mobile">
            @foreach ($links as [$label, $href, $active])
                <x-responsive-nav-link :href="$href" :active="$active">{{ $label }}</x-responsive-nav-link>
            @endforeach
        </nav>

        {{-- Guests: from sm up the header already shows both buttons. --}}
        <div @class(['mt-3 space-y-1 border-t border-neutral-200 pt-3', 'sm:hidden' => ! $user])>
            @auth
                <p class="px-3 text-sm font-semibold text-neutral-900">{{ $user->name }}</p>
                <p class="truncate px-3 pb-1 text-sm text-neutral-600">{{ $user->email }} · {{ $stickerCount }} {{ \Illuminate\Support\Str::plural('sticker', $stickerCount) }}</p>
                <x-responsive-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')">Notifications</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('profile.edit')" :active="request()->routeIs('profile.edit')">Profile &amp; address</x-responsive-nav-link>
                @if ($user->isPubliclyViewable())
                    <x-responsive-nav-link :href="route('profile.show', $user->username)" target="_blank">Public profile</x-responsive-nav-link>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex min-h-10 w-full cursor-pointer items-center rounded-lg px-4 text-sm font-medium text-error hover:bg-error/10">Log out</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-outline w-full">Log in</a>
            @endauth
        </div>
    </div>
</header>
