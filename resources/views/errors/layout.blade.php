{{-- Self-contained on purpose: no database, session, auth, Livewire or built assets. --}}
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>@yield('title') — Chess Puzzle Challenge</title>
        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <style>
            * { box-sizing: border-box; margin: 0; }
            body {
                min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem;
                font-family: Inter, system-ui, sans-serif; color: #111; background-color: #fefefe;
                background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='48' height='48'%3E%3Cg fill='%23111111' fill-opacity='0.035'%3E%3Crect width='24' height='24'/%3E%3Crect width='24' height='24' x='24' y='24'/%3E%3C/g%3E%3C/svg%3E");
            }
            main { width: 100%; max-width: 28rem; padding: 2.5rem 1.5rem; text-align: center; background: #fff; border: 1px solid #e5e5e5; border-radius: 1rem; }
            .mark { display: inline-block; width: 3.5rem; height: 3.5rem; border-radius: 1rem; background: #B7FF00; }
            .code { margin-top: 1.25rem; font-size: .75rem; font-weight: 700; letter-spacing: .2em; color: #737373; }
            h1 { margin-top: .5rem; font-family: 'Red Hat Display', system-ui, sans-serif; font-size: 1.875rem; font-weight: 900; }
            p { margin-top: .75rem; line-height: 1.6; color: #525252; }
            a { display: inline-block; margin-top: 1.75rem; padding: .75rem 1.5rem; border-radius: .5rem; background: #111; color: #fff; font-weight: 600; font-size: .875rem; text-decoration: none; }
            a:focus-visible { outline: 2px solid #111; outline-offset: 2px; }
        </style>
    </head>
    <body>
        <main>
            <svg class="mark" viewBox="0 0 64 64" fill="#111" aria-hidden="true"><path d="M32 10a9 9 0 0 1 5.6 16.05H41v5h-4.6c.5 6.4 2.6 10.9 6.6 13.95V49h4v6H17v-6h4v-4c4-3.05 6.1-7.55 6.6-13.95H23v-5h3.4A9 9 0 0 1 32 10z"/></svg>
            <p class="code">ERROR @yield('code')</p>
            <h1>@yield('title')</h1>
            <p>@yield('message')</p>
            <a href="/">Back to home</a>
        </main>
    </body>
</html>
