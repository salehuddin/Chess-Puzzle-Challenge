<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="brand">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        {{-- Before first paint, so revealed content does not flash. Undone if app.js never runs. --}}
        <script>
            (function (root) {
                root.classList.add('js');
                setTimeout(function () {
                    if (! root.classList.contains('reveal-ready')) root.classList.remove('js');
                }, 3000);
            })(document.documentElement);
        </script>
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- Pages override these with slots or attributes: title, description, image. --}}
        @php
            // Attribute values arrive already escaped; HtmlString stops a second pass.
            $escaped = fn (string $key) => ($value = ($attributes ?? null)?->get($key)) === null
                ? null
                : new \Illuminate\Support\HtmlString($value);
            $title ??= $escaped('title') ?? config('app.name', 'Chess Puzzle Challenge');
            $description ??= $escaped('description') ?? 'Solve a chess puzzle challenge. Earn a custom physical medal. Shipped within Malaysia.';
            $image ??= ($attributes ?? null)?->get('image');
        @endphp
        <title>{{ $title }}</title>
        <meta name="description" content="{{ $description }}">
        <x-ui.share-meta :title="$title" :description="$description" :image="$image" />

        <x-ui.favicons />

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="flex min-h-screen flex-col bg-base-100 text-base-content antialiased">

        <x-site-header :has-reviews="(bool) ($attributes ?? null)?->get('has-reviews')" />

        <main class="flex-1">
            {{ $slot }}
        </main>

        <x-site-footer />

        @livewireScripts
        @stack('scripts')
    </body>
</html>
