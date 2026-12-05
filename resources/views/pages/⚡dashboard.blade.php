<?php

use App\Support\ActionLimit;
use App\Models\Deck;
use App\Models\Review;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Dashboard')] class extends Component {
    /**
     * The deck the user is being asked to confirm deleting.
     */
    #[Locked]
    public ?int $deletingDeckId = null;

    /**
     * Order of the reviewer grid: recent (newest first), name (A to Z) or due (most to study first).
     */
    #[Url(except: 'recent')]
    public string $sort = 'recent';

    public function mount(): void
    {
        $this->authorize('viewAny', Deck::class);
    }

    /**
     * The user's decks, newest first, with total / due / new card counts
     * loaded in the same query (no N+1).
     *
     * @return Collection<int, Deck>
     */
    #[Computed]
    public function decks(): Collection
    {
        $decks = Auth::user()->decks()
            ->withStudyCounts()
            ->latest()
            ->orderByDesc('id') // stable order for decks created in the same second
            ->get();

        return match ($this->sort) {
            'name' => $decks->sortBy(fn (Deck $deck) => mb_strtolower($deck->title))->values(),
            'due' => $decks->sortByDesc(fn (Deck $deck) => [$deck->studyableCount(), $deck->due_cards_count])->values(),
            default => $decks,
        };
    }

    public function updatedSort(): void
    {
        if (! in_array($this->sort, ['recent', 'name', 'due'], true)) {
            $this->sort = 'recent';
        }

        unset($this->decks);
    }

    /**
     * Answers given on each of the last 7 days (oldest first), for the "This week" chart.
     *
     * @return list<array{date: \Illuminate\Support\Carbon, count: int}>
     */
    #[Computed]
    public function week(): array
    {
        $counts = Review::query()
            ->where('user_id', Auth::id())
            ->where('reviewed_at', '>=', today()->subDays(6))
            ->pluck('reviewed_at')
            ->countBy(fn ($at) => Carbon::parse($at)->toDateString());

        return collect(range(6, 0))
            ->map(fn (int $daysAgo) => [
                'date' => today()->subDays($daysAgo),
                'count' => (int) ($counts[today()->subDays($daysAgo)->toDateString()] ?? 0),
            ])
            ->all();
    }

    /**
     * The reviewer with the most cards to study right now, shown in the "Up next" banner.
     */
    #[Computed]
    public function upNext(): ?Deck
    {
        return $this->decks
            ->filter(fn (Deck $deck) => $deck->studyableCount() > 0)
            ->sortByDesc(fn (Deck $deck) => [$deck->due_cards_count, $deck->studyableCount()])
            ->first();
    }

    /**
     * Totals for the stat tiles (from the deck counts already loaded, plus two small review queries).
     *
     * @return array{ready: int, reviewedToday: int, streak: int, cards: int}
     */
    #[Computed]
    public function stats(): array
    {
        $reviews = Review::query()->where('user_id', Auth::id());

        return [
            'ready' => $this->decks->sum(fn (Deck $deck) => $deck->studyableCount()),
            'reviewedToday' => (clone $reviews)->where('reviewed_at', '>=', today())->count(),
            'streak' => $this->streak($reviews),
            'cards' => (int) $this->decks->sum('cards_count'),
        ];
    }

    #[Computed]
    public function deletingDeck(): ?Deck
    {
        return $this->deletingDeckId
            ? $this->decks->firstWhere('id', $this->deletingDeckId)
            : null;
    }

    /**
     * Step 1: ask the user to confirm.
     */
    public function confirmDelete(int $deckId): void
    {
        $deck = $this->findOwnDeck($deckId);
        $this->authorize('delete', $deck);

        $this->deletingDeckId = $deck->id;
        Flux::modal('confirm-deck-deletion')->show();
    }

    /**
     * Step 2: move the deck (with its cards) to the Trash. It can be restored from there.
     */
    public function deleteDeck(): void
    {
        if (! ActionLimit::attempt('delete')) {
            return;
        }

        $deck = $this->findOwnDeck((int) $this->deletingDeckId);
        $this->authorize('delete', $deck);

        $deck->delete();

        $this->deletingDeckId = null;
        unset($this->decks, $this->deletingDeck, $this->upNext, $this->stats, $this->week);

        Flux::modal('confirm-deck-deletion')->close();
        Flux::toast(variant: 'success', text: __('Reviewer moved to the trash.'));
    }

    /**
     * Days in a row with at least one review, ending today (or yesterday, if today has no reviews yet).
     *
     * @param  \Illuminate\Database\Eloquent\Builder<Review>  $reviews
     */
    private function streak($reviews): int
    {
        $days = (clone $reviews)
            ->where('reviewed_at', '>=', today()->subDays(365))
            ->pluck('reviewed_at')
            ->map(fn ($at) => Carbon::parse($at)->toDateString())
            ->unique()
            ->flip();

        $day = $days->has(today()->toDateString()) ? today() : today()->subDay();
        $streak = 0;

        while ($days->has($day->toDateString())) {
            $streak++;
            $day = $day->subDay();
        }

        return $streak;
    }

    private function findOwnDeck(int $deckId): Deck
    {
        return Auth::user()->decks()->findOrFail($deckId);
    }
}; ?>

@php
    // A name typed all in capitals or all in lowercase ("MARIA CLARA", "maria") is tidied to "Maria".
    // A name with its own mixed capitals keeps them: "McDonald" stays "McDonald", "QA Tester" stays "QA".
    $fullName = trim(auth()->user()->name);
    $oneCase = $fullName === mb_strtoupper($fullName) || $fullName === mb_strtolower($fullName);
    $firstName = \Illuminate\Support\Str::of($fullName)->before(' ');
    $firstName = $oneCase ? $firstName->title() : $firstName->ucfirst();
    $stats = $this->stats;
    $week = $this->week;
    $weekMax = max(1, max(array_column($week, 'count')));
    $weekTotal = array_sum(array_column($week, 'count'));
    // Study sessions left part-way ("Resume later"), by deck id.
    $paused = \App\Services\StudyProgress::summaries($this->decks->pluck('id'));
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? __('Good morning') : ($hour < 18 ? __('Good afternoon') : __('Good evening'));
@endphp

<div class="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-8">
    {{-- Hero: greeting, what to study next, and this week's activity --}}
    <section class="relative overflow-hidden rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm sm:p-8 dark:border-zinc-700/70 dark:bg-zinc-900">
        <div aria-hidden="true" class="pointer-events-none absolute -start-24 -top-32 size-96 rounded-full bg-brand-500/10 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -end-20 -bottom-40 size-96 rounded-full bg-brand-500/10 blur-3xl"></div>

        <div class="relative grid gap-8 lg:grid-cols-[minmax(0,1fr)_19rem] lg:items-center">
            <div class="min-w-0">
                <p class="text-xs font-semibold tracking-[0.18em] text-brand-500 uppercase dark:text-brand-300">{{ now()->translatedFormat('l, F j') }}</p>
                <h1 class="mt-2 font-serif text-4xl font-medium tracking-tight text-zinc-900 sm:text-5xl dark:text-white">
                    {{ __('Welcome back, :name.', ['name' => $firstName]) }}
                </h1>
                <p class="mt-2 text-zinc-500 dark:text-zinc-400">
                    <span class="sr-only">{{ $greeting }}. </span>
                    @if ($this->decks->isEmpty())
                        {{ __('Create your first reviewer to get started.') }}
                    @elseif ($stats['ready'] > 0)
                        {{ trans_choice('You have :count card ready to study.|You have :count cards ready to study.', $stats['ready']) }}
                    @else
                        {{ __('Nothing is due right now. Nice work!') }}
                    @endif
                </p>

                @if ($next = $this->upNext)
                    {{-- Up next: the reviewer with the most to study --}}
                    <div class="mt-6 flex flex-wrap items-center gap-4 rounded-2xl bg-linear-to-r from-brand-500 to-brand-600 p-4 text-white shadow-lg shadow-brand-500/25 sm:p-5" data-test="up-next">
                        <x-deck-monogram :deck="$next" class="size-12 rounded-xl text-xl ring-2 ring-white/30" />
                        <div class="min-w-44 flex-1">
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-white/70 uppercase">{{ __('Up next') }}</p>
                            <p class="truncate font-serif text-xl font-medium">{{ $next->title }}</p>
                            <p class="text-xs text-white/80">
                                {{ trans_choice(':count card ready|:count cards ready', $next->studyableCount()) }}
                                @if ($next->due_cards_count > 0)
                                    &middot; {{ __(':count due for review', ['count' => $next->due_cards_count]) }}
                                @endif
                                &middot; {{ __('about :min min', ['min' => max(1, (int) ceil($next->studyableCount() * 10 / 60))]) }}
                            </p>
                        </div>
                        <a href="{{ route('decks.study', $next) }}" wire:navigate data-ripple class="group inline-flex items-center justify-center gap-2 rounded-full bg-white max-sm:w-full px-5 py-2.5 text-sm font-semibold text-brand-600 shadow-md transition hover:-translate-y-0.5 hover:shadow-lg">
                            {{ __('Study now') }}
                            <flux:icon.arrow-right variant="micro" class="transition group-hover:translate-x-1" />
                        </a>
                    </div>
                @else
                    <div class="mt-6 flex flex-wrap gap-2">
                        <flux:button variant="primary" icon="plus" :href="route('decks.create')" wire:navigate data-test="new-deck-button">
                            {{ __('New Reviewer') }}
                        </flux:button>
                    </div>
                @endif
            </div>

            {{-- This week: answers per day --}}
            <div class="rounded-2xl border border-zinc-200/80 bg-white/70 p-5 backdrop-blur dark:border-zinc-700/70 dark:bg-zinc-800/40" data-test="this-week">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-semibold text-zinc-900 dark:text-white">{{ __('This week') }}</p>
                    @if ($stats['streak'] > 0)
                        <span class="inline-flex items-center gap-1 rounded-full bg-orange-500/10 px-2 py-0.5 text-xs font-semibold text-orange-600 dark:text-orange-300" data-test="streak-chip">
                            <flux:icon.fire variant="micro" /> {{ trans_choice(':count-day streak|:count-day streak', $stats['streak']) }}
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 rounded-full bg-zinc-500/10 px-2 py-0.5 text-xs font-medium text-zinc-500 dark:text-zinc-400" data-test="streak-chip">
                            <flux:icon.fire variant="micro" /> {{ __('Start a streak today') }}
                        </span>
                    @endif
                </div>
                <div class="mt-4 flex gap-2" role="img" aria-label="{{ trans_choice(':count answer this week|:count answers this week', $weekTotal) }}">
                    @foreach ($week as $day)
                        @php
                            $isToday = $day['date']->isToday();
                        @endphp
                        <div class="flex flex-1 flex-col items-center gap-1.5">
                            {{-- A fixed-height track, so the bar's % height has something to measure against --}}
                            <div class="relative h-20 w-full">
                                <div
                                    @class([
                                        'absolute inset-x-0 bottom-0 rounded-md transition-all',
                                        'bg-linear-to-t from-brand-500 to-brand-400 shadow-sm shadow-brand-500/30' => $isToday && $day['count'] > 0,
                                        'bg-brand-500/30 dark:bg-brand-400/30' => ! $isToday && $day['count'] > 0,
                                        'bg-zinc-200 dark:bg-zinc-700' => $day['count'] === 0,
                                    ])
                                    style="height: {{ $day['count'] > 0 ? max(12, (int) round($day['count'] / $weekMax * 100)) : 6 }}%"
                                    title="{{ $day['date']->translatedFormat('l') }}: {{ trans_choice(':count answer|:count answers', $day['count']) }}"
                                ></div>
                            </div>
                            <span @class(['text-[11px] font-medium', 'text-brand-600 dark:text-brand-300' => $isToday, 'text-zinc-400 dark:text-zinc-500' => ! $isToday])>
                                {{ \Illuminate\Support\Str::substr($day['date']->translatedFormat('D'), 0, 2) }}
                            </span>
                        </div>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-zinc-500 dark:text-zinc-400">{{ trans_choice(':count answer this week|:count answers this week', $weekTotal) }}</p>
            </div>
        </div>
    </section>

    @if ($this->decks->isEmpty())
        {{-- Empty state --}}
        <div class="relative overflow-hidden rounded-3xl border border-dashed border-zinc-300 px-6 py-20 text-center dark:border-zinc-700">
            <div aria-hidden="true" class="relative mx-auto mb-8 h-24 w-32">
                <span class="absolute inset-0 translate-x-4 -translate-y-3 rotate-6 rounded-xl border border-brand-500/20 bg-brand-500/10"></span>
                <span class="absolute inset-0 translate-x-2 -translate-y-1.5 rotate-3 rounded-xl border border-brand-500/25 bg-brand-500/15"></span>
                <span class="absolute inset-0 flex flex-col justify-center gap-2 rounded-xl border border-brand-500/30 bg-white px-5 shadow-lg dark:bg-zinc-900">
                    <span class="h-1.5 rounded bg-brand-400/70"></span>
                    <span class="h-1.5 w-2/3 rounded bg-brand-400/40"></span>
                </span>
            </div>
            <h2 class="font-serif text-2xl font-medium text-zinc-900 dark:text-white">{{ __('No reviewers yet') }}</h2>
            <p class="mx-auto mt-2 max-w-md text-zinc-500 dark:text-zinc-400">{{ __('A reviewer is a set of flashcards for one subject. Write your own cards, or generate them from your notes with AI.') }}</p>
            <flux:button variant="primary" icon="plus" :href="route('decks.create')" wire:navigate class="mt-6">
                {{ __('Create a reviewer') }}
            </flux:button>
        </div>
    @else
        {{-- Stats --}}
        <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ([
                ['academic-cap', __('Ready to study'), $stats['ready'], 'stat-ready', 'bg-brand-500/10 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300', __('due + new cards')],
                ['check-circle', __('Reviewed today'), $stats['reviewedToday'], 'stat-today', 'bg-green-500/10 text-green-600 dark:bg-green-500/15 dark:text-green-300', __('answers given today')],
                ['fire', __('Day streak'), $stats['streak'], 'stat-streak', 'bg-orange-500/10 text-orange-600 dark:bg-orange-500/15 dark:text-orange-300', __('days in a row')],
                ['rectangle-stack', __('Total cards'), $stats['cards'], 'stat-cards', 'bg-zinc-500/10 text-zinc-600 dark:bg-zinc-500/15 dark:text-zinc-300', trans_choice('in :count reviewer|in :count reviewers', $this->decks->count())],
            ] as [$icon, $label, $value, $test, $tone, $hint])
                <div class="rounded-2xl border border-zinc-200 bg-white p-4 transition hover:shadow-md hover:shadow-zinc-950/5 dark:border-zinc-700/70 dark:bg-zinc-900" data-test="{{ $test }}">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-sm leading-tight font-medium text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-xl {{ $tone }}">
                            <flux:icon :name="$icon" variant="mini" class="size-4.5" />
                        </span>
                    </div>
                    <dd class="mt-2 text-3xl font-semibold tabular-nums text-zinc-900 dark:text-white">{{ number_format($value) }}</dd>
                    <p class="mt-0.5 truncate text-xs text-zinc-400 dark:text-zinc-500">{{ $hint }}</p>
                </div>
            @endforeach
        </dl>

        {{-- Reviewers --}}
        <section x-data="{ q: '', matches(title) { return this.q.trim() === '' || title.includes(this.q.trim().toLowerCase()); } }">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-baseline gap-3">
                    <h2 class="font-serif text-2xl font-medium text-zinc-900 dark:text-white">{{ __('My Reviewers') }}</h2>
                    <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ trans_choice(':count reviewer|:count reviewers', $this->decks->count()) }}</span>
                </div>

                <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                    @if ($this->decks->count() > 1)
                        <div class="flex-1 sm:w-52 sm:flex-none">
                            <flux:input x-model="q" size="sm" icon="magnifying-glass" :placeholder="__('Search reviewers')" :aria-label="__('Search reviewers')" clearable data-test="deck-search" />
                        </div>
                        <flux:radio.group wire:model.live="sort" variant="segmented" size="sm" :aria-label="__('Sort reviewers')" data-test="deck-sort">
                            <flux:radio value="recent">{{ __('Recent') }}</flux:radio>
                            <flux:radio value="name">{{ __('A–Z') }}</flux:radio>
                            <flux:radio value="due">{{ __('Most due') }}</flux:radio>
                        </flux:radio.group>
                    @endif
                    @if ($this->upNext)
                        <flux:button size="sm" variant="primary" icon="plus" :href="route('decks.create')" wire:navigate data-test="new-deck-button">
                            {{ __('New Reviewer') }}
                        </flux:button>
                    @endif
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($this->decks as $deck)
                    @php
                        $total = $deck->cards_count;
                        $learned = max(0, $total - $deck->due_cards_count - $deck->new_cards_count);
                        $pct = fn (int $n) => $total > 0 ? round($n / $total * 100, 2) : 0;
                    @endphp

                    <article
                        wire:key="deck-{{ $deck->id }}"
                        x-show="matches(@js(mb_strtolower($deck->title.' '.$deck->description)))"
                        class="group/deck relative flex flex-col overflow-hidden rounded-3xl border border-zinc-200 bg-white p-5 transition duration-200 hover:-translate-y-0.5 hover:border-brand-500/40 hover:shadow-xl hover:shadow-brand-500/5 dark:border-zinc-700/70 dark:bg-zinc-900 dark:hover:border-brand-400/40"
                    >
                        <div class="flex items-start gap-4">
                            <x-deck-monogram :deck="$deck" class="size-12 rounded-2xl text-xl transition group-hover/deck:-rotate-6" />

                            <div class="min-w-0 flex-1">
                                <a href="{{ route('decks.show', $deck) }}" wire:navigate class="block truncate text-base font-semibold text-zinc-900 transition after:absolute after:inset-0 hover:text-brand-600 dark:text-white dark:hover:text-brand-300">
                                    {{ $deck->title }}
                                </a>
                                <p class="mt-0.5 line-clamp-2 min-h-10 text-sm text-zinc-500 dark:text-zinc-400">
                                    {{ $deck->description ?: __('No description') }}
                                </p>
                            </div>

                            <div class="relative z-10">
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" class="-me-2 -mt-1" :aria-label="__('Options for :title', ['title' => $deck->title])" />

                                    <flux:menu>
                                        <flux:menu.item icon="pencil-square" :href="route('decks.edit', $deck)" wire:navigate :aria-label="__('Edit :title', ['title' => $deck->title])">
                                            {{ __('Edit') }}
                                        </flux:menu.item>
                                        <flux:menu.item icon="sparkles" :href="route('decks.generate', $deck)" wire:navigate>
                                            {{ __('Generate with AI') }}
                                        </flux:menu.item>
                                        <flux:menu.separator />
                                        <flux:menu.item variant="danger" icon="trash" wire:click="confirmDelete({{ $deck->id }})" :aria-label="__('Delete :title', ['title' => $deck->title])" data-test="delete-deck-{{ $deck->id }}">
                                            {{ __('Move to trash') }}
                                        </flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </div>
                        </div>

                        @if ($total > 0)
                            {{-- Where the cards are: learned / due / new --}}
                            <div class="mt-5">
                                <div class="flex h-2 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800" role="img" aria-label="{{ __(':learned learned, :due due, :new new', ['learned' => $learned, 'due' => $deck->due_cards_count, 'new' => $deck->new_cards_count]) }}">
                                    <div class="h-full bg-green-500" style="width: {{ $pct($learned) }}%"></div>
                                    <div class="h-full bg-amber-400" style="width: {{ $pct($deck->due_cards_count) }}%"></div>
                                    <div class="h-full bg-brand-400" style="width: {{ $pct($deck->new_cards_count) }}%"></div>
                                </div>
                                <div class="mt-2.5 flex flex-wrap gap-x-3 gap-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                                    <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-green-500"></span>{{ __(':count learned', ['count' => $learned]) }}</span>
                                    @if ($deck->due_cards_count > 0)
                                        <span class="inline-flex items-center gap-1.5 font-medium text-amber-700 dark:text-amber-300" data-test="deck-due-count"><span class="size-2 rounded-full bg-amber-400"></span>{{ __(':count due', ['count' => $deck->due_cards_count]) }}</span>
                                    @endif
                                    @if ($deck->new_cards_count > 0)
                                        <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-brand-400"></span>{{ __(':count new', ['count' => $deck->new_cards_count]) }}</span>
                                    @endif
                                    <span class="ms-auto tabular-nums">{{ trans_choice(':count card|:count cards', $total) }}</span>
                                </div>
                            </div>
                        @else
                            <div class="mt-5 flex items-center gap-2 rounded-xl bg-zinc-50 px-3 py-2.5 text-xs text-zinc-500 dark:bg-zinc-800/50 dark:text-zinc-400" data-test="deck-empty">
                                <flux:icon.rectangle-stack variant="micro" /> {{ __('No cards yet. Add some to start studying.') }}
                                <span class="sr-only">{{ trans_choice(':count card|:count cards', 0) }}</span>
                            </div>
                        @endif

                        @isset($paused[$deck->id])
                            <p class="mt-3 inline-flex w-fit items-center gap-1 rounded-full bg-brand-100 px-2.5 py-1 text-xs font-medium text-brand-700 dark:bg-brand-400/10 dark:text-brand-300" data-test="deck-paused">
                                <flux:icon.pause variant="micro" class="size-3.5" />
                                {{ __('Paused · :done / :total', $paused[$deck->id]) }}
                            </p>
                        @endisset

                        <div class="relative z-10 mt-auto flex items-center gap-2 pt-5">
                            @isset($paused[$deck->id])
                                <flux:button size="sm" variant="primary" icon="play" :href="route('decks.study', $deck)" wire:navigate class="flex-1" data-test="resume-deck">
                                    {{ __('Resume') }}
                                </flux:button>
                            @elseif ($total === 0)
                                <flux:button size="sm" icon="plus" :href="route('decks.show', $deck)" wire:navigate class="flex-1" data-test="add-cards">
                                    {{ __('Add cards') }}
                                </flux:button>
                            @elseif ($deck->studyableCount() > 0)
                                <flux:button size="sm" variant="primary" icon="academic-cap" :href="route('decks.study', $deck)" wire:navigate class="flex-1">
                                    {{ __('Study now') }}
                                    <span class="ms-0.5 rounded-full bg-white/25 px-1.5 text-[11px] tabular-nums">{{ $deck->studyableCount() }}</span>
                                </flux:button>
                            @else
                                <flux:button size="sm" icon="check" :href="route('decks.study', $deck)" wire:navigate class="flex-1">
                                    {{ __('All caught up') }}
                                </flux:button>
                            @endif
                            <flux:button size="sm" variant="ghost" icon="eye" :href="route('decks.show', $deck)" wire:navigate>
                                {{ __('Cards') }}
                            </flux:button>
                        </div>
                    </article>
                @endforeach

                {{-- Add another --}}
                <a href="{{ route('decks.create') }}" wire:navigate data-ripple x-show="q.trim() === ''" class="group flex min-h-56 flex-col items-center justify-center gap-3 rounded-3xl border-2 border-dashed border-zinc-200 p-5 text-zinc-500 transition hover:border-brand-500/40 hover:bg-brand-500/[0.03] hover:text-brand-600 dark:border-zinc-700/70 dark:text-zinc-400 dark:hover:border-brand-400/40 dark:hover:text-brand-300">
                    <span class="flex size-12 items-center justify-center rounded-full bg-zinc-100 transition group-hover:scale-110 group-hover:rotate-90 group-hover:bg-brand-500/10 dark:bg-zinc-800">
                        <flux:icon.plus />
                    </span>
                    <span class="font-medium">{{ __('New Reviewer') }}</span>
                    <span class="text-xs text-zinc-400 dark:text-zinc-500">{{ __('A new subject, chapter or exam') }}</span>
                </a>
            </div>
        </section>
    @endif

    <flux:modal name="confirm-deck-deletion" variant="bare" class="alert-dialog">
        <x-alert-panel tone="danger" icon="trash" :title="__('Move this reviewer to the trash?')">
            @if ($this->deletingDeck)
                {{ trans_choice('":title" and its :count card will be moved to the trash. You can restore it from the Trash page.|":title" and its :count cards will be moved to the trash. You can restore them from the Trash page.', $this->deletingDeck->cards_count, ['title' => $this->deletingDeck->title]) }}
            @endif

            <x-slot:actions>
                <flux:modal.close>
                    <flux:button variant="filled" class="w-full">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" icon="trash" class="w-full sm:w-auto" wire:click="deleteDeck" data-test="confirm-delete-deck-button">
                    {{ __('Move to trash') }}
                </flux:button>
            </x-slot:actions>
        </x-alert-panel>
    </flux:modal>
</div>
