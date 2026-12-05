{{-- Layout for the Privacy Policy and Terms of Use pages (same light maroon-and-white style as the welcome page). --}}
@props(['title', 'heading', 'backUrl' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => $title])
    </head>
    <body class="min-h-screen bg-white font-sans text-zinc-700 antialiased">
        <a href="#content" class="sr-only rounded-md bg-brand-500 px-4 py-2 text-white focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-50">{{ __('Skip to content') }}</a>

        <div class="mx-auto max-w-3xl px-6">
            <header class="flex items-center justify-between border-b border-brand-500/10 py-5">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <x-app-logo-icon class="size-9" />
                    <span class="text-[15px] font-semibold tracking-[0.18em] text-zinc-900">ACADECARDS</span>
                </a>
                <nav class="flex items-center gap-4 text-sm" aria-label="{{ __('Legal pages') }}">
                    <a href="{{ route('privacy') }}" @class(['transition hover:text-brand-600', 'font-semibold text-brand-600' => request()->routeIs('privacy'), 'text-zinc-500' => ! request()->routeIs('privacy')])>{{ __('Privacy') }}</a>
                    <a href="{{ route('terms') }}" @class(['transition hover:text-brand-600', 'font-semibold text-brand-600' => request()->routeIs('terms'), 'text-zinc-500' => ! request()->routeIs('terms')])>{{ __('Terms') }}</a>
                </nav>
            </header>

            <main id="content" class="py-10">
                {{-- Back to the page the user came from (see LegalPageController) --}}
                <a
                    href="{{ $backUrl ?? (auth()->check() ? route('dashboard') : route('home')) }}"
                    data-ripple
                    data-test="legal-back"
                    class="group mb-10 inline-flex items-center gap-2 rounded-full border border-brand-500/20 bg-white px-4 py-2 text-sm font-medium text-zinc-700 shadow-sm transition hover:-translate-x-0.5 hover:border-brand-500/40 hover:text-brand-600"
                >
                    <flux:icon.arrow-left variant="micro" class="transition group-hover:-translate-x-0.5" />
                    {{ __('Back') }}
                </a>

                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-500">{{ __('Legal') }}</p>
                <h1 class="mt-3 font-serif text-4xl font-medium tracking-tight text-zinc-900 sm:text-5xl">{{ $heading }}</h1>
                <p class="mt-3 text-sm text-zinc-500">
                    {{ __('Last updated: :date', ['date' => \Illuminate\Support\Carbon::parse(config('app.legal_updated'))->format('F j, Y')]) }}
                </p>

                <div class="legal-text mt-10">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </body>
</html>
