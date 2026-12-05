<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <a href="#main-content" class="sr-only rounded-md bg-white px-4 py-2 text-sm font-medium text-zinc-900 shadow focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50">{{ __('Skip to main content') }}</a>
        @php
            // Counts for the sidebar: one query for the reviewers (with their due / new counts), one for the trash.
            $sidebarDecks = auth()->user()->decks()->withStudyCounts()->get();
            $sidebarTrash = app(\App\Services\Trash::class)->count(auth()->user());
        @endphp

        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <a href="{{ route('dashboard') }}" wire:navigate class="group flex min-w-0 items-center gap-3 rounded-xl px-1 py-1" data-test="sidebar-brand">
                    <x-app-logo-icon class="size-9 shrink-0 transition group-hover:scale-105" />
                    <span class="grid leading-tight">
                        <span class="text-sm font-bold tracking-[0.08em] text-zinc-900 dark:text-white">{{ config('app.name', 'ACADECARDS') }}</span>
                        <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Study smarter, not longer') }}</span>
                    </span>
                </a>
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <x-sidebar-today :decks="$sidebarDecks" class="mx-1 mt-1" />

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Study')" class="grid">
                    <flux:sidebar.item icon="rectangle-stack" :href="route('dashboard')" :current="request()->routeIs('dashboard', 'decks.show', 'decks.edit', 'decks.study', 'decks.generate')" :badge="$sidebarDecks->count() ?: null" wire:navigate data-test="sidebar-reviewers">
                        {{ __('My Reviewers') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="plus-circle" :href="route('decks.create')" :current="request()->routeIs('decks.create')" wire:navigate>
                        {{ __('New Reviewer') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="sparkles" :href="route('inspiration')" :current="request()->routeIs('inspiration')" wire:navigate data-test="sidebar-inspiration">
                        {{ __('Inspiration') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="trash" :href="route('trash')" :current="request()->routeIs('trash')" :badge="$sidebarTrash ?: null" wire:navigate data-test="sidebar-trash">
                        {{ __('Trash') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                <flux:sidebar.group :heading="__('Account')" class="grid">
                    <flux:sidebar.item icon="cog-6-tooth" :href="route('profile.edit')" :current="request()->routeIs('profile.edit', 'appearance.edit')" wire:navigate data-test="sidebar-settings">
                        {{ __('Settings') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" />

            <p class="px-2 text-xs text-zinc-400 dark:text-zinc-500">
                <a href="{{ route('privacy') }}" class="hover:text-zinc-700 hover:underline dark:hover:text-zinc-300">{{ __('Privacy') }}</a>
                <span class="mx-1" aria-hidden="true">&middot;</span>
                <a href="{{ route('terms') }}" class="hover:text-zinc-700 hover:underline dark:hover:text-zinc-300">{{ __('Terms') }}</a>
                <span class="mx-1" aria-hidden="true">&middot;</span>
                &copy; {{ now()->year }}
            </p>
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>

            @include('partials.confirm-dialog')
        @endpersist

        @fluxScripts(['nonce' => \Illuminate\Support\Facades\Vite::cspNonce()])
    </body>
</html>
