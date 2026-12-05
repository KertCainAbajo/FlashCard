{{--
    Settings frame: the section menu (cards on wide screens, tabs on phones) and the page's content.
--}}
@php
    $sections = [
        ['route' => 'profile.edit', 'icon' => 'user-circle', 'label' => __('Profile'), 'hint' => __('Your name and account')],
        ['route' => 'appearance.edit', 'icon' => 'swatch', 'label' => __('Appearance'), 'hint' => __('Theme and eye comfort')],
    ];
@endphp

<div class="grid items-start gap-8 lg:grid-cols-[15rem_minmax(0,1fr)]">
    <nav aria-label="{{ __('Settings') }}" class="lg:sticky lg:top-6">
        <ul class="flex gap-2 overflow-x-auto rounded-2xl border border-zinc-200 bg-white p-1.5 lg:flex-col lg:p-2 dark:border-zinc-700/70 dark:bg-zinc-900">
            @foreach ($sections as $section)
                @php
                    $active = request()->routeIs($section['route']);
                @endphp
                <li class="flex-1 lg:flex-none">
                    <a
                        href="{{ route($section['route']) }}"
                        wire:navigate
                        @if ($active) aria-current="page" @endif
                        @class([
                            'flex items-center gap-3 rounded-xl px-3 py-2.5 transition',
                            'bg-brand-500/10 text-brand-700 dark:bg-brand-500/15 dark:text-brand-200' => $active,
                            'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white' => ! $active,
                        ])
                    >
                        <span @class([
                            'flex size-8 shrink-0 items-center justify-center rounded-lg',
                            'bg-brand-500 text-white shadow-sm shadow-brand-500/30' => $active,
                            'bg-zinc-100 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400' => ! $active,
                        ])>
                            <flux:icon :name="$section['icon']" variant="mini" class="size-4.5" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold">{{ $section['label'] }}</span>
                            <span class="hidden truncate text-xs opacity-70 lg:block">{{ $section['hint'] }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="flex min-w-0 max-w-3xl flex-col gap-6">
        {{ $slot }}
    </div>
</div>
