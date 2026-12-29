@props(['title', 'description', 'image' => null])

@php
    // Values may arrive as slots (already escaped HTML), so reduce them to plain text first.
    $plain = fn ($value) => trim(html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $image = $plain($image) ?: 'images/og-default.png';
    $image = url($image);
@endphp

<link rel="canonical" href="{{ url()->current() }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Chess Puzzle Challenge">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:title" content="{{ $plain($title) }}">
<meta property="og:description" content="{{ $plain($description) }}">
<meta property="og:image" content="{{ $image }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $plain($title) }}">
<meta name="twitter:description" content="{{ $plain($description) }}">
<meta name="twitter:image" content="{{ $image }}">
