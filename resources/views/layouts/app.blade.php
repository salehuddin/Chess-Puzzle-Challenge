<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="brand">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'Chess Puzzle Challenge') }}</title>
        <meta name="description" content="{{ $description ?? 'Solve chess puzzles and earn physical medals.' }}">

        <x-ui.favicons />

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('vite')
        @livewireStyles
    </head>
    <body class="flex min-h-screen flex-col bg-base-100 text-base-content antialiased">

        <x-site-header />

        {{-- Optional page header --}}
        @isset($header)
            <div class="border-b border-neutral-200 bg-white">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    {{ $header }}
                </div>
            </div>
        @endisset

        {{-- The single page container: pages should not add their own max-width or side padding. --}}
        <main class="page-enter mx-auto w-full max-w-7xl flex-1 px-4 pt-8 pb-16 sm:px-6 lg:px-8">
            <x-flash-status class="mb-6" />

            {{ $slot }}
        </main>

        <x-site-footer />

        @livewireScripts
        @stack('scripts')
    </body>
</html>
