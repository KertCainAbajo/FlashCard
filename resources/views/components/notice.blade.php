{{--
    An inline alert inside a page (errors, warnings, tips): an icon chip, an optional title and the text.

    <x-notice tone="danger" icon="exclamation-triangle" title="...">message</x-notice>
--}}
@props([
    'tone' => 'brand', // brand | danger | warning | success | neutral
    'icon' => 'information-circle',
    'title' => null,
])

@php
    $tones = [
        'brand' => ['box' => 'border-brand-500/20 bg-brand-500/[0.04] dark:border-brand-400/20 dark:bg-brand-500/[0.07]', 'chip' => 'bg-brand-500/10 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300', 'title' => 'text-brand-700 dark:text-brand-200'],
        'danger' => ['box' => 'border-red-200 bg-red-50/70 dark:border-red-500/25 dark:bg-red-500/[0.07]', 'chip' => 'bg-red-500/10 text-red-600 dark:bg-red-500/15 dark:text-red-300', 'title' => 'text-red-700 dark:text-red-200'],
        'warning' => ['box' => 'border-amber-200 bg-amber-50/70 dark:border-amber-400/25 dark:bg-amber-400/[0.07]', 'chip' => 'bg-amber-400/20 text-amber-700 dark:bg-amber-400/15 dark:text-amber-300', 'title' => 'text-amber-800 dark:text-amber-200'],
        'success' => ['box' => 'border-green-200 bg-green-50/70 dark:border-green-500/25 dark:bg-green-500/[0.07]', 'chip' => 'bg-green-500/10 text-green-600 dark:bg-green-500/15 dark:text-green-300', 'title' => 'text-green-800 dark:text-green-200'],
        'neutral' => ['box' => 'border-zinc-200 bg-zinc-50/80 dark:border-zinc-700/70 dark:bg-zinc-800/40', 'chip' => 'bg-zinc-200/70 text-zinc-600 dark:bg-zinc-700/70 dark:text-zinc-300', 'title' => 'text-zinc-800 dark:text-zinc-100'],
    ];
    $t = $tones[$tone] ?? $tones['brand'];
    $role = in_array($tone, ['danger', 'warning'], true) ? 'alert' : 'status';
@endphp

<div role="{{ $role }}" {{ $attributes->class('flex items-start gap-3 rounded-2xl border px-4 py-3.5 text-start text-sm '.$t['box']) }}>
    <span class="flex size-8 shrink-0 items-center justify-center rounded-full {{ $t['chip'] }}" aria-hidden="true">
        <flux:icon :name="$icon" variant="mini" class="size-4.5" />
    </span>
    <div class="min-w-0 flex-1 self-center leading-relaxed text-zinc-600 dark:text-zinc-300">
        @if ($title)
            <p class="font-semibold {{ $t['title'] }}">{{ $title }}</p>
        @endif
        {{ $slot }}
    </div>
</div>
