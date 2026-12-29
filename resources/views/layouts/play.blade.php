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
    <body class="antialiased bg-base-100 text-base-content min-h-screen">

        {{-- Brand accent --}}
        <div class="h-1 bg-brand"></div>

        {{-- Page Content --}}
        <main class="w-full max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-2 sm:py-4">
            {{-- Clears itself, so it never takes room from the board for long. --}}
            <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show">
                <x-flash-status class="mb-4" />
            </div>

            {{ $slot }}
        </main>

        @livewireScripts
    </body>
</html>
