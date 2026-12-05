<?php

use App\Models\Deck;
use App\Models\Review;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard')] class extends Component {
    /**
     * The deck the user is being asked to confirm deleting.
     */
    #[Locked]
    public ?int $deletingDeckId = null;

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
        return Auth::user()->decks()
            ->withStudyCounts()
            ->latest()
            ->orderByDesc('id') // stable order for decks created in the same second
            ->get();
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
        $deck = $this->findOwnDeck((int) $this->deletingDeckId);
        $this->authorize('delete', $deck);

        $deck->delete();

        $this->deletingDeckId = null;
        unset($this->decks, $this->deletingDeck, $this->upNext, $this->stats);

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
    $firstName = \Illuminate\Support\Str::of(auth()->user()->name)->before(' ')->title();
    $stats = $this->stats;
    // Study sessions left part-way ("Resume later"), by deck id.
    $paused = \App\Services\StudyProgress::summaries($this->decks->pluck('id'));
@endphp

<div class="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-8">
    {{-- Greeting --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-brand-500 dark:text-brand-300">{{ now()->translatedFormat('l, F j') }}</p>
            <h1 class="mt-2 font-serif text-4xl font-medium tracking-tight text-zinc-900 dark:text-white">
                {{ __('Welcome back, :name.', ['name' => $firstName]) }}
            </h1>
            <p class="mt-2 text-zinc-500 dark:text-zinc-400">
                @if ($this->decks->isEmpty())
                    {{ __('Create your first reviewer to get started.') }}
                @elseif ($stats['ready'] > 0)
                    {{ trans_choice('You have :count card ready to study.|You have :count cards ready to study.', $stats['ready']) }}
                @else
                    {{ __('Nothing is due right now. Nice work!') }}
                @endif
            </p>
        </div>

        <flux:button variant="primary" icon="plus" :href="route('decks.create')" wire:navigate data-test="new-deck-button">
            {{ __('New Reviewer') }}
        </flux:button>
    </div>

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
                ['academic-cap', __('Ready to study'), $stats['ready'], 'stat-ready'],
                ['check-circle', __('Reviewed today'), $stats['reviewedToday'], 'stat-today'],
                ['fire', __('Day streak'), $stats['streak'], 'stat-streak'],
                ['rectangle-stack', __('Total cards'), $stats['cards'], 'stat-cards'],
            ] as [$icon, $label, $value, $test])
                <div class="flex items-center gap-4 rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-700/70 dark:bg-zinc-900" data-test="{{ $test }}">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-500/10 text-brand-500 dark:bg-brand-500/15 dark:text-brand-300">
                        <flux:icon :name="$icon" variant="mini" />
                    </span>
                    <div class="min-w-0">
                        <dt class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                        <dd class="text-2xl font-semibold text-zinc-900 tabular-nums dark:text-white">{{ number_format($value) }}</dd>
                    </div>
                </div>
            @endforeach
        </dl>

        {{-- Up next --}}
        @if ($next = $this->upNext)
            <section class="relative overflow-hidden rounded-3xl bg-linear-to-br from-brand-500 via-brand-600 to-brand-700 p-6 text-white shadow-xl shadow-brand-900/30 sm:p-8" data-test="up-next">
                <div aria-hidden="true" class="absolute -top-16 -right-10 size-64 rounded-full bg-white/10 blur-2xl"></div>
                <div aria-hidden="true" class="absolute -bottom-20 left-1/3 size-56 rounded-full bg-brand-300/20 blur-3xl"></div>

                <div class="relative flex flex-wrap items-center justify-between gap-6">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-white/70">{{ __('Up next') }}</p>
                        <h2 class="mt-2 truncate font-serif text-3xl font-medium">{{ $next->title }}</h2>
                        <p class="mt-2 text-sm text-white/80">
                            {{ trans_choice(':count card ready|:count cards ready', $next->studyableCount()) }}
                            @if ($next->due_cards_count > 0)
                                &middot; {{ __(':count due for review', ['count' => $next->due_cards_count]) }}
                            @endif
                            &middot; {{ __('about :min min', ['min' => max(1, (int) ceil($next->studyableCount() * 10 / 60))]) }}
                        </p>
                    </div>

                    <a href="{{ route('decks.study', $next) }}" wire:navigate data-ripple class="group inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-semibold text-brand-600 shadow-lg transition hover:-translate-y-0.5 hover:shadow-xl">
                        <flux:icon.academic-cap variant="mini" />
                        {{ __('Study now') }}
                        <flux:icon.arrow-right variant="micro" class="transition group-hover:translate-x-1" />
                    </a>
                </div>
            </section>
        @endif

        {{-- Reviewers --}}
        <section>
            <div class="mb-4 flex items-baseline justify-between">
                <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('My Reviewers') }}</h2>
                <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ trans_choice(':count reviewer|:count reviewers', $this->decks->count()) }}</span>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($this->decks as $deck)
                    @php
                        $studied = max(0, $deck->cards_count - $deck->new_cards_count);
                        $progress = $deck->cards_count > 0 ? (int) round($studied / $deck->cards_count * 100) : 0;
                    @endphp

                    <article wire:key="deck-{{ $deck->id }}" class="group/deck flex flex-col rounded-2xl border border-zinc-200 bg-white p-5 transition duration-200 hover:-translate-y-0.5 hover:border-brand-500/40 hover:shadow-xl hover:shadow-brand-500/5 dark:border-zinc-700/70 dark:bg-zinc-900 dark:hover:border-brand-400/40">
                        <div class="flex items-start gap-4">
                            <x-deck-monogram :deck="$deck" class="size-12 rounded-xl text-xl" />

                            <div class="min-w-0 flex-1">
                                <a href="{{ route('decks.show', $deck) }}" wire:navigate class="block truncate text-base font-semibold text-zinc-900 transition hover:text-brand-600 dark:text-white dark:hover:text-brand-300">
                                    {{ $deck->title }}
                                </a>
                                <p class="mt-0.5 line-clamp-2 min-h-10 text-sm text-zinc-500 dark:text-zinc-400">
                                    {{ $deck->description ?: __('No description') }}
                                </p>
                            </div>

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

                        {{-- Progress: cards studied at least once --}}
                        <div class="mt-5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-zinc-500 dark:text-zinc-400">{{ __(':studied of :total studied', ['studied' => $studied, 'total' => $deck->cards_count]) }}</span>
                                <span class="font-medium text-zinc-700 tabular-nums dark:text-zinc-300">{{ $progress }}%</span>
                            </div>
                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('Progress') }}">
                                <div class="h-full rounded-full bg-linear-to-r from-brand-400 to-brand-500 transition-all" style="width: {{ $progress }}%"></div>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-1.5 text-xs font-medium">
                            <span class="inline-flex items-center gap-1 rounded-full bg-zinc-100 px-2.5 py-1 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                <flux:icon.rectangle-stack variant="micro" class="size-3.5" />
                                {{ trans_choice(':count card|:count cards', $deck->cards_count) }}
                            </span>
                            @if ($deck->due_cards_count > 0)
                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-amber-700 dark:bg-amber-400/10 dark:text-amber-300" data-test="deck-due-count">
                                    <flux:icon.clock variant="micro" class="size-3.5" />
                                    {{ __(':count due', ['count' => $deck->due_cards_count]) }}
                                </span>
                            @endif
                            @isset($paused[$deck->id])
                                <span class="inline-flex items-center gap-1 rounded-full bg-violet-100 px-2.5 py-1 text-violet-700 dark:bg-violet-400/10 dark:text-violet-300" data-test="deck-paused">
                                    <flux:icon.pause variant="micro" class="size-3.5" />
                                    {{ __('Paused · :done / :total', $paused[$deck->id]) }}
                                </span>
                            @endisset
                            @if ($deck->new_cards_count > 0)
                                <span class="inline-flex items-center gap-1 rounded-full bg-brand-500/10 px-2.5 py-1 text-brand-600 dark:bg-brand-400/10 dark:text-brand-300">
                                    <flux:icon.sparkles variant="micro" class="size-3.5" />
                                    {{ __(':count new', ['count' => $deck->new_cards_count]) }}
                                </span>
                            @endif
                        </div>

                        <div class="mt-5 flex items-center gap-2 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                            @isset($paused[$deck->id])
                                <flux:button size="sm" variant="primary" icon="play" :href="route('decks.study', $deck)" wire:navigate class="flex-1" data-test="resume-deck">
                                    {{ __('Resume') }}
                                </flux:button>
                            @elseif ($deck->studyableCount() > 0)
                                <flux:button size="sm" variant="primary" icon="academic-cap" :href="route('decks.study', $deck)" wire:navigate class="flex-1">
                                    {{ __('Study now') }}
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
                <a href="{{ route('decks.create') }}" wire:navigate data-ripple class="group flex min-h-48 flex-col items-center justify-center gap-3 rounded-2xl border-2 border-dashed border-zinc-200 p-5 text-zinc-500 transition hover:border-brand-500/40 hover:text-brand-600 dark:border-zinc-700/70 dark:text-zinc-400 dark:hover:border-brand-400/40 dark:hover:text-brand-300">
                    <span class="flex size-12 items-center justify-center rounded-full bg-zinc-100 transition group-hover:scale-110 group-hover:bg-brand-500/10 dark:bg-zinc-800">
                        <flux:icon.plus />
                    </span>
                    <span class="font-medium">{{ __('New Reviewer') }}</span>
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
