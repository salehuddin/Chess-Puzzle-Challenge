@php
    $link = 'inline-block py-1 text-white/80 hover:text-white hover:underline';
    $heading = 'mb-3 text-xs font-bold uppercase tracking-[0.2em] text-white/70';
@endphp

<footer {{ $attributes->class('site-footer bg-neutral-900 text-white') }}>
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="mb-10 grid grid-cols-1 gap-10 md:grid-cols-4">
            <div class="md:col-span-2">
                <x-ui.logo on-dark />
                <p class="mt-3 max-w-xs text-sm leading-relaxed text-white/70">
                    Finish a challenge. Earn a custom-designed physical medal. Shipped within Malaysia.
                </p>
                <p class="mt-4 text-xs leading-relaxed text-white/70">
                    Puzzles sourced from the open <a href="https://lichess.org" target="_blank" rel="noopener" class="underline hover:text-brand">Lichess</a> puzzle database.
                </p>
            </div>

            <div>
                <h2 class="{{ $heading }}">Platform</h2>
                <ul class="space-y-1 text-sm">
                    <li><a href="{{ url('/challenges') }}" class="{{ $link }}">Browse challenges</a></li>
                    <li><a href="{{ url('/challenges#bundles') }}" class="{{ $link }}">Bundles</a></li>
                    <li><a href="{{ url('/#how-it-works') }}" class="{{ $link }}">How it works</a></li>
                    <li><a href="{{ url('/#faq') }}" class="{{ $link }}">FAQ</a></li>
                    @auth
                        <li><a href="{{ route('hall-of-fame') }}" class="{{ $link }}">Hall of Fame</a></li>
                        @if (auth()->user()->isStaff())
                            <li><a href="{{ route('docs.index') }}" class="{{ $link }}">Documentation</a></li>
                        @endif
                    @endauth
                </ul>
            </div>

            <div>
                <h2 class="{{ $heading }}">Account</h2>
                <ul class="space-y-1 text-sm">
                    @auth
                        <li><a href="{{ route('dashboard') }}" class="{{ $link }}">My challenges</a></li>
                        <li><a href="{{ route('profile.edit') }}" class="{{ $link }}">Profile &amp; address</a></li>
                    @else
                        <li><a href="{{ route('login') }}" class="{{ $link }}">Log in</a></li>
                        <li><a href="{{ route('register') }}" class="{{ $link }}">Get started</a></li>
                    @endauth
                </ul>
            </div>
        </div>

        <div class="flex flex-col items-center justify-between gap-4 border-t border-white/10 pt-8 text-sm text-white/70 sm:flex-row">
            <p>© {{ date('Y') }} Chess Puzzle Challenge. All rights reserved.</p>
            @if(($legalPages = \App\Support\Legal::publicPages()) !== [])
                <ul class="flex flex-wrap justify-center gap-x-4">
                    @foreach($legalPages as $page => $title)
                        <li><a href="{{ route('legal.'.$page) }}" class="{{ $link }}">{{ $title }}</a></li>
                    @endforeach
                </ul>
            @endif
            <p>Powering physical trophies for digital victories.</p>
        </div>
    </div>
</footer>
