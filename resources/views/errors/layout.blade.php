{{--
    Branded page for "expected" errors (403, 404, 419, 429), in the app's maroon-and-white style, light or dark.
    500 and 503 use errors/minimal instead: they must still show when the app itself is broken.

    Sections: code, title, message. Optional: icon (a Flux icon name).
--}}
@php
    $signedIn = auth()->check();
    $homeUrl = $signedIn ? route('dashboard') : route('home');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => trim($__env->yieldContent('title'))])
    </head>
    <body class="min-h-screen bg-white font-sans text-zinc-700 antialiased dark:bg-zinc-900 dark:text-zinc-300">
        <div aria-hidden="true" class="pointer-events-none fixed inset-0 overflow-hidden">
            <div class="absolute -top-40 left-1/2 size-[36rem] -translate-x-1/2 rounded-full bg-brand-500/10 blur-3xl dark:bg-brand-500/15"></div>
        </div>

        <main class="relative mx-auto flex min-h-screen max-w-xl flex-col items-center justify-center px-6 py-16 text-center" data-test="error-page">
            <a href="{{ $homeUrl }}" class="mb-12 flex items-center gap-3">
                <x-app-logo-icon class="size-9" />
                <span class="text-[15px] font-semibold tracking-[0.18em] text-zinc-900 dark:text-white">ACADECARDS</span>
            </a>

            <div class="flex size-16 items-center justify-center rounded-2xl bg-brand-500/10 text-brand-600 dark:bg-brand-400/10 dark:text-brand-300">
                <flux:icon :icon="trim($__env->yieldContent('icon')) ?: 'exclamation-circle'" class="size-8" />
            </div>

            <p class="mt-6 text-xs font-semibold tracking-[0.2em] text-brand-500 uppercase dark:text-brand-300">{{ __('Error :code', ['code' => trim($__env->yieldContent('code'))]) }}</p>
            <h1 class="mt-3 font-serif text-4xl font-medium tracking-tight text-zinc-900 sm:text-5xl dark:text-white">@yield('title')</h1>
            <p class="mt-4 text-zinc-500 dark:text-zinc-400">@yield('message')</p>

            <div class="mt-9 flex flex-col items-center gap-3 sm:flex-row">
                <a href="{{ $homeUrl }}" data-test="error-home" class="inline-flex items-center gap-2 rounded-full bg-brand-500 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand-500/20 transition hover:bg-brand-600">
                    <flux:icon :icon="$signedIn ? 'rectangle-stack' : 'home'" variant="micro" />
                    {{ $signedIn ? __('Go to My Reviewers') : __('Go to the home page') }}
                </a>
                <button type="button" data-error-back data-home="{{ $homeUrl }}" class="inline-flex items-center gap-2 rounded-full border border-zinc-200 bg-white px-5 py-2.5 text-sm font-medium text-zinc-700 transition hover:border-brand-500/40 hover:text-brand-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:text-brand-300">
                    <flux:icon.arrow-left variant="micro" />
                    {{ __('Go back') }}
                </button>
            </div>
        </main>

        {{-- No onclick="" here: the Content-Security-Policy blocks inline handlers. --}}
        <script @nonce>
            document.querySelector('[data-error-back]')?.addEventListener('click', (event) => {
                history.length > 1 ? history.back() : location.assign(event.currentTarget.dataset.home)
            })
        </script>
    </body>
</html>
