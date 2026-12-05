{{--
    The look shared by every pop-up alert: a tinted halo, an icon in a soft ring, a serif title,
    the message, then the buttons in a footer.

    Inside a Flux modal:  <flux:modal name="..." variant="bare" class="alert-dialog"> <x-alert-panel ...> </flux:modal>
    Inside a <dialog>:    pass :closable="false" and add your own close handling (see partials/confirm-dialog).

    Slots: default = the message; "actions" = the buttons; "title" may be a slot instead of the prop;
    "glyph" replaces the icon.
--}}
@props([
    'tone' => 'brand', // brand | danger | warning | success
    'icon' => 'information-circle',
    'title' => null,
    'closable' => true,
])

@php
    $tones = [
        'brand' => ['glow' => 'from-brand-500/15 dark:from-brand-500/20', 'chip' => 'bg-brand-500/10 text-brand-600 ring-brand-500/[0.07] dark:bg-brand-500/15 dark:text-brand-300 dark:ring-brand-400/10'],
        'danger' => ['glow' => 'from-red-500/15 dark:from-red-500/20', 'chip' => 'bg-red-500/10 text-red-600 ring-red-500/[0.07] dark:bg-red-500/15 dark:text-red-300 dark:ring-red-400/10'],
        'warning' => ['glow' => 'from-amber-400/20 dark:from-amber-400/15', 'chip' => 'bg-amber-400/15 text-amber-600 ring-amber-400/10 dark:bg-amber-400/15 dark:text-amber-300 dark:ring-amber-300/10'],
        'success' => ['glow' => 'from-green-500/15 dark:from-green-500/20', 'chip' => 'bg-green-500/10 text-green-600 ring-green-500/[0.07] dark:bg-green-500/15 dark:text-green-300 dark:ring-green-400/10'],
    ];
    $t = $tones[$tone] ?? $tones['brand'];
@endphp

<div {{ $attributes->class('relative overflow-hidden rounded-3xl border border-zinc-200/80 bg-white text-center shadow-2xl shadow-zinc-950/15 dark:border-zinc-700/70 dark:bg-zinc-900') }}>
    <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-36 bg-linear-to-b {{ $t['glow'] }} to-transparent"></div>

    @if ($closable)
        <div class="absolute end-3 top-3 z-10">
            <flux:modal.close>
                <flux:button variant="ghost" size="sm" icon="x-mark" :aria-label="__('Close')" class="rounded-full! text-zinc-400! hover:text-zinc-800! dark:text-zinc-500! dark:hover:text-white!" />
            </flux:modal.close>
        </div>
    @endif

    <div class="relative px-6 pt-9 pb-6 sm:px-8">
        <span class="alert-glyph mx-auto flex size-16 items-center justify-center rounded-full ring-8 {{ $t['chip'] }}" aria-hidden="true">
            @isset($glyph)
                {{ $glyph }}
            @else
                <flux:icon :name="$icon" class="size-7" />
            @endisset
        </span>

        @if ($title)
            <h2 class="mt-5 font-serif text-2xl font-medium text-balance text-zinc-900 dark:text-white">{{ $title }}</h2>
        @endif

        @if ($slot->isNotEmpty())
            <div class="mx-auto mt-2 max-w-sm text-sm leading-relaxed text-pretty text-zinc-500 dark:text-zinc-400">{{ $slot }}</div>
        @endif
    </div>

    @isset($actions)
        <div class="relative flex flex-col-reverse gap-2 border-t border-zinc-100 bg-zinc-50/80 px-6 py-4 sm:flex-row sm:justify-center dark:border-zinc-800 dark:bg-zinc-950/30 [&>*]:sm:min-w-32">
            {{ $actions }}
        </div>
    @endisset
</div>
