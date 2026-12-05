{{--
    Bare error page for 500 and 503. On purpose it uses no database, no session, no Vite assets and no
    components, so it still shows when those are what broke. Inline styles follow the maroon theme.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title') - {{ config('app.name', 'ACADECARDS') }}</title>
        <link rel="icon" href="/favicon.ico" sizes="any">
        <style>
            :root { color-scheme: light dark; }
            body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #fff; color: #3f3f46;
                font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif; text-align: center; }
            main { max-width: 34rem; padding: 4rem 1.5rem; }
            .brand { font-weight: 600; letter-spacing: .18em; color: #18181b; font-size: 15px; }
            .code { margin-top: 3rem; font-size: 12px; font-weight: 600; letter-spacing: .2em; text-transform: uppercase; color: #7f1d23; }
            h1 { margin: .75rem 0 0; font-family: Georgia, "Times New Roman", serif; font-weight: 500; font-size: 2.5rem; color: #18181b; }
            p { color: #71717a; line-height: 1.6; }
            a { display: inline-block; margin-top: 1.5rem; padding: .65rem 1.25rem; border-radius: 999px; background: #7f1d23; color: #fff;
                text-decoration: none; font-size: 14px; font-weight: 600; }
            a:hover { background: #6b171c; }
            @media (prefers-color-scheme: dark) {
                body { background: #18181b; color: #d4d4d8; }
                .brand, h1 { color: #fff; }
                .code { color: #dca0a4; }
                p { color: #a1a1aa; }
            }
        </style>
    </head>
    <body>
        <main data-test="error-page">
            <div class="brand">ACADECARDS</div>
            <div class="code">{{ __('Error :code', ['code' => trim($__env->yieldContent('code'))]) }}</div>
            <h1>@yield('title')</h1>
            <p>@yield('message')</p>
            <a href="/">{{ __('Try again from the start') }}</a>
        </main>
    </body>
</html>
