{{--
    The sidebar's "Today" card: how many cards are ready, and a shortcut to the reviewer
    with the most to study (the same pick as "Up next" on My Reviewers).
--}}
@props(['decks'])

@php
    $ready = $decks->sum(fn ($deck) => $deck->studyableCount());
    $next = $decks->filter(fn ($deck) => $deck->studyableCount() > 0)
        ->sortByDesc(fn ($deck) => [$deck->studyableCount(), $deck->due_cards_count])
        ->first();

    // Nothing to study: say why (no reviewers, no cards, or everything done for now).
    [$title, $hint] = match (true) {
        $decks->isEmpty() => [__('No reviewers yet'), __('Make one to start studying.')],
        $decks->sum('cards_count') === 0 => [__('No cards yet'), __('Add cards to start studying.')],
        default => [__('All caught up'), __('Nothing is due right now.')],
    };
@endphp

<div {{ $attributes->class([
        'relative overflow-hidden rounded-2xl border p-3.5',
        'border-brand-500/20 bg-linear-to-br from-brand-500/10 via-white to-white dark:from-brand-500/20 dark:via-zinc-900 dark:to-zinc-900' => $next,
        'border-zinc-200 bg-white dark:border-zinc-700/70 dark:bg-zinc-900' => ! $next,
    ]) }} data-test="sidebar-today">
    <p class="text-[11px] font-semibold tracking-[0.16em] text-zinc-400 uppercase dark:text-zinc-500">{{ __('Today') }}</p>

    @if ($next)
        <p class="mt-1 text-sm text-zinc-700 dark:text-zinc-200">
            <span class="text-2xl font-semibold tabular-nums text-zinc-900 dark:text-white">{{ $ready }}</span>
            {{ trans_choice('card ready|cards ready', $ready) }}
        </p>
        <a
            href="{{ route('decks.study', $next) }}"
            wire:navigate
            data-ripple
            class="group mt-3 flex items-center gap-2 rounded-xl bg-brand-500 px-3 py-2 text-sm font-semibold text-white shadow-sm shadow-brand-500/30 transition hover:bg-brand-600"
            data-test="sidebar-study-now"
        >
            <flux:icon.academic-cap variant="micro" class="shrink-0" />
            <span class="min-w-0 flex-1 truncate">{{ __('Study :title', ['title' => $next->title]) }}</span>
            <flux:icon.arrow-right variant="micro" class="shrink-0 transition group-hover:translate-x-0.5" />
        </a>
    @else
        <p class="mt-1 flex items-center gap-1.5 text-sm font-medium text-zinc-700 dark:text-zinc-200">
            <flux:icon.check-circle variant="mini" class="text-green-600 dark:text-green-400" />
            {{ $title }}
        </p>
        <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ $hint }}</p>
    @endif
</div>
