{{--
    The account card at the bottom of the sidebar: who is signed in, with Settings and Log out.
    Long names are cut with "..."; hovering shows the full name.
--}}
@php
    $user = auth()->user();
@endphp

<flux:dropdown position="top" align="start" {{ $attributes }}>
    <button
        type="button"
        class="group flex w-full items-center gap-3 rounded-2xl border border-zinc-200 bg-white p-2 pe-3 text-start shadow-xs transition hover:border-brand-500/30 hover:shadow-sm dark:border-zinc-700/70 dark:bg-zinc-900 dark:hover:border-brand-400/40"
        title="{{ $user->name }}"
        data-test="sidebar-menu-button"
    >
        <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-brand-400 to-brand-600 text-sm font-semibold text-white shadow-sm" aria-hidden="true">
            {{ $user->initials() }}
        </span>
        <span class="grid min-w-0 flex-1 leading-tight">
            <span class="truncate text-sm font-semibold text-zinc-900 dark:text-white">{{ $user->name }}</span>
            <span class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $user->email }}</span>
        </span>
        <flux:icon.chevron-up-down variant="micro" class="shrink-0 text-zinc-400 transition group-hover:text-zinc-600 dark:group-hover:text-zinc-200" />
    </button>

    <flux:menu class="min-w-60">
        <div class="flex items-center gap-2.5 px-2 py-2 text-start text-sm">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-brand-400 to-brand-600 text-sm font-semibold text-white" aria-hidden="true">
                {{ $user->initials() }}
            </span>
            <div class="grid min-w-0 flex-1 leading-tight">
                <span class="font-semibold break-words text-zinc-900 dark:text-white">{{ $user->name }}</span>
                <span class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $user->email }}</span>
            </div>
        </div>
        <flux:menu.separator />
        <flux:menu.item :href="route('profile.edit')" icon="user-circle" wire:navigate>
            {{ __('Profile') }}
        </flux:menu.item>
        <flux:menu.item :href="route('appearance.edit')" icon="sun" wire:navigate>
            {{ __('Appearance') }}
        </flux:menu.item>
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
