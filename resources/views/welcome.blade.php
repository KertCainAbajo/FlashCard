<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', ['title' => __('Welcome')])
    </head>
    <body class="min-h-screen bg-white antialiased dark:bg-linear-to-b dark:from-neutral-950 dark:to-neutral-900">
        <div class="mx-auto flex min-h-svh max-w-3xl flex-col px-6 py-6">
            <header class="flex items-center justify-between gap-4">
                <x-app-logo href="{{ route('home') }}" />

                <nav class="flex items-center gap-2">
                    @auth
                        <flux:button size="sm" variant="primary" :href="route('dashboard')">{{ __('My Reviewers') }}</flux:button>
                    @else
                        <flux:button size="sm" variant="ghost" :href="route('login')">{{ __('Log in') }}</flux:button>
                        @if (Route::has('register'))
                            <flux:button size="sm" variant="primary" :href="route('register')">{{ __('Sign up') }}</flux:button>
                        @endif
                    @endauth
                </nav>
            </header>

            <main class="flex flex-1 flex-col items-center justify-center gap-6 py-16 text-center">
                <flux:icon.rectangle-stack class="size-14 text-zinc-400" />
                <flux:heading size="xl" level="1" class="text-3xl! sm:text-4xl!">
                    {{ __('Learn anything with flashcards') }}
                </flux:heading>
                <flux:text class="max-w-md text-base">
                    {{ __('Build your own reviewers, flip through cards, and keep track of what you know.') }}
                </flux:text>
                <div class="flex flex-wrap justify-center gap-2">
                    @auth
                        <flux:button variant="primary" :href="route('dashboard')">{{ __('Go to My Reviewers') }}</flux:button>
                    @else
                        @if (Route::has('register'))
                            <flux:button variant="primary" :href="route('register')">{{ __('Get started') }}</flux:button>
                        @endif
                        <flux:button :href="route('login')">{{ __('Log in') }}</flux:button>
                    @endauth
                </div>
            </main>
        </div>

        @fluxScripts
    </body>
</html>
