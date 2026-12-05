{{--
    One block on a settings page: a card with an icon, a title, a short description and its content.

    <x-settings-section icon="user" :title="__('Your name')" :description="__('...')"> ... </x-settings-section>
    tone="danger" gives the red "Danger zone" look.
--}}
@props([
    'icon' => 'cog-6-tooth',
    'title',
    'description' => null,
    'tone' => 'brand', // brand | danger
])

@php
    $danger = $tone === 'danger';
@endphp

<section {{ $attributes->class([
    'rounded-3xl border bg-white p-5 shadow-sm sm:p-6 dark:bg-zinc-900',
    'border-zinc-200 dark:border-zinc-700/70' => ! $danger,
    'border-red-200 dark:border-red-500/25' => $danger,
]) }}>
    <div class="flex items-start gap-3">
        <span @class([
            'flex size-10 shrink-0 items-center justify-center rounded-full',
            'bg-brand-500/10 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300' => ! $danger,
            'bg-red-500/10 text-red-600 dark:bg-red-500/15 dark:text-red-300' => $danger,
        ]) aria-hidden="true">
            <flux:icon :name="$icon" variant="mini" />
        </span>
        <div class="min-w-0">
            <h2 @class(['font-semibold', 'text-zinc-900 dark:text-white' => ! $danger, 'text-red-700 dark:text-red-300' => $danger])>{{ $title }}</h2>
            @if ($description)
                <p class="mt-0.5 text-sm text-zinc-500 dark:text-zinc-400">{{ $description }}</p>
            @endif
        </div>
    </div>

    <div class="mt-5">
        {{ $slot }}
    </div>
</section>
