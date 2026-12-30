<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="brand">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'Chess Puzzle Challenge') }}</title>

        <x-ui.favicons />

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-base-100 text-base-content antialiased">
        <div class="bg-chess-pattern-brand-light flex min-h-screen flex-col items-center justify-center px-4 py-12">
            <div class="page-enter w-full max-w-md">
                <div class="mb-8 flex flex-col items-center">
                    <x-ui.logo />
                    <p class="mt-2 text-sm text-neutral-600">Play. Complete. Earn your medal.</p>
                </div>

                <main class="rounded-2xl bg-white p-6 shadow-warm-lg ring-1 ring-neutral-900/10 sm:p-8">
                    {{ $slot }}
                </main>

                <div class="mt-6 text-center">
                    <a href="{{ url('/') }}" class="inline-block py-1 text-sm text-neutral-600 hover:text-neutral-900 hover:underline">← Back to home</a>
                </div>
            </div>
        </div>
    </body>
</html>
