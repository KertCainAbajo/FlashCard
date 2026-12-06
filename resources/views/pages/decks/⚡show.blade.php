<?php

use App\Livewire\Forms\CardForm;
use App\Models\Card;
use App\Models\Deck;
use App\Support\ActionLimit;
use App\Support\Quota;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public Deck $deck;

    // "Add a card" form.
    public CardForm $newCard;

    // Inline editor; only one card is edited at a time.
    #[Locked]
    public ?int $editingCardId = null;

    public CardForm $editCard;

    public function mount(Deck $deck): void
    {
        $this->authorize('view', $deck);

        $this->deck = $deck;
    }

    /**
     * @return Collection<int, Card>
     */
    #[Computed]
    public function cards(): Collection
    {
        return $this->deck->cards()->orderBy('id')->get();
    }

    /**
     * Counts for the header: new (never studied), due now, and learned (studied, not due yet).
     *
     * @return array{total: int, new: int, due: int, learned: int}
     */
    #[Computed]
    public function stats(): array
    {
        $now = now();
        $new = $this->cards->filter(fn (Card $card): bool => $card->isNew())->count();
        $due = $this->cards->filter(fn (Card $card): bool => ! $card->isNew() && $card->due_at->lte($now))->count();

        return [
            'total' => $this->cards->count(),
            'new' => $new,
            'due' => $due,
            'learned' => $this->cards->count() - $new - $due,
        ];
    }

    public function addCard(): void
    {
        $this->authorize('update', $this->deck);
        ActionLimit::hit('add-card', 'newCard.front');
        Quota::ensureCanAddCards(Auth::user(), 1, 'newCard.front');

        $this->newCard->createIn($this->deck);

        $this->newCard->reset();
        unset($this->cards, $this->stats);

        // Put the cursor back in the "front" field so cards can be added quickly.
        $this->js("document.getElementById('new-card-front')?.focus()");
    }

    public function startEditing(int $cardId): void
    {
        $this->authorize('update', $this->deck);

        $card = $this->findCard($cardId);

        $this->editCard->resetErrorBag();
        $this->editingCardId = $card->id;
        $this->editCard->fillFrom($card);
    }

    public function cancelEditing(): void
    {
        $this->editCard->resetErrorBag();
        $this->editCard->reset();
        $this->editingCardId = null;
    }

    public function updateCard(): void
    {
        $this->authorize('update', $this->deck);
        ActionLimit::hit('edit-card', 'editCard.front');

        $this->editCard->update($this->findCard((int) $this->editingCardId));

        $this->cancelEditing();
        unset($this->cards, $this->stats);

        Flux::toast(variant: 'success', text: __('Card updated.'));
    }

    public function deleteCard(int $cardId): void
    {
        $this->authorize('update', $this->deck);

        if (! ActionLimit::attempt('delete')) {
            return;
        }

        $this->findCard($cardId)->delete();

        if ($this->editingCardId === $cardId) {
            $this->cancelEditing();
        }

        unset($this->cards, $this->stats);

        Flux::toast(text: __('Card moved to the trash.'));
    }

    /**
     * Only cards that belong to this deck can be found, so a tampered id
     * can never reach another user's card.
     */
    private function findCard(int $cardId): Card
    {
        return $this->deck->cards()->findOrFail($cardId);
    }

    public function render()
    {
        return $this->view()->title($this->deck->title);
    }
}; ?>

@php
    $stats = $this->stats;
    $studyable = $stats['due'] + $stats['new'];
@endphp

<div class="mx-auto flex w-full max-w-6xl flex-col gap-8">
    {{-- Header: monogram, title, actions, then the numbers --}}
    <header class="relative overflow-hidden rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm sm:p-8 dark:border-zinc-700/70 dark:bg-zinc-900">
        <div aria-hidden="true" class="pointer-events-none absolute -end-24 -top-28 size-80 rounded-full bg-brand-500/10 blur-3xl"></div>

        <flux:breadcrumbs class="relative mb-5">
            <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>{{ __('My Reviewers') }}</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ $deck->title }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="relative flex flex-wrap items-start justify-between gap-6">
            <div class="flex min-w-0 items-start gap-4">
                <x-deck-monogram :deck="$deck" class="size-14 rounded-2xl text-2xl" />
                <div class="min-w-0">
                    <h1 class="font-serif text-3xl font-medium tracking-tight break-words text-zinc-900 sm:text-4xl dark:text-white">{{ $deck->title }}</h1>
                    <p class="mt-1 max-w-2xl break-words text-zinc-500 dark:text-zinc-400">
                        {{ $deck->description ?: __('Add cards below, then study them with spaced repetition.') }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <flux:button icon="pencil-square" :href="route('decks.edit', $deck)" wire:navigate>
                    {{ __('Edit Reviewer') }}
                </flux:button>
                <flux:button icon="sparkles" :href="route('decks.generate', $deck)" wire:navigate data-test="generate-with-ai-button">
                    {{ __('Generate with AI') }}
                </flux:button>
                <flux:button variant="primary" icon="academic-cap" :href="route('decks.study', $deck)" wire:navigate data-test="study-button">
                    {{ __('Study') }}
                    @if ($studyable > 0)
                        <span class="ms-1 rounded-full bg-white/25 px-1.5 text-xs font-semibold tabular-nums">{{ $studyable }}</span>
                    @endif
                </flux:button>
            </div>
        </div>

        <dl class="relative mt-7 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ([
                ['label' => __('Cards'), 'value' => $stats['total'], 'icon' => 'rectangle-stack', 'tone' => 'text-zinc-500 dark:text-zinc-400', 'test' => 'stat-total'],
                ['label' => __('Due now'), 'value' => $stats['due'], 'icon' => 'clock', 'tone' => 'text-amber-500 dark:text-amber-300', 'test' => 'stat-due'],
                ['label' => __('New'), 'value' => $stats['new'], 'icon' => 'sparkles', 'tone' => 'text-brand-500 dark:text-brand-300', 'test' => 'stat-new'],
                ['label' => __('Learned'), 'value' => $stats['learned'], 'icon' => 'check-badge', 'tone' => 'text-green-600 dark:text-green-300', 'test' => 'stat-learned'],
            ] as $tile)
                <div class="rounded-2xl border border-zinc-100 bg-zinc-50/70 px-4 py-3 dark:border-zinc-800 dark:bg-zinc-800/40">
                    <dt class="flex items-center gap-1.5 text-xs font-medium text-zinc-500 dark:text-zinc-400">
                        <flux:icon :name="$tile['icon']" variant="micro" class="{{ $tile['tone'] }}" /> {{ $tile['label'] }}
                    </dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums text-zinc-900 dark:text-white" data-test="{{ $tile['test'] }}">{{ $tile['value'] }}</dd>
                </div>
            @endforeach
        </dl>
    </header>

    {{-- Side by side only on wide screens: next to the sidebar on a tablet the card list got too narrow. --}}
    <div class="grid items-start gap-8 xl:grid-cols-[minmax(0,22rem)_minmax(0,1fr)]">
        {{-- Add a card: stays in view while scrolling the list on wide screens --}}
        <form
            wire:submit="addCard"
            x-on:keydown.ctrl.enter.prevent="$wire.addCard()"
            x-on:keydown.meta.enter.prevent="$wire.addCard()"
            class="rounded-3xl border border-zinc-200 bg-white p-5 shadow-sm lg:sticky lg:top-6 dark:border-zinc-700/70 dark:bg-zinc-900"
            data-test="add-card-form"
        >
            <div class="mb-4 flex items-center gap-3">
                <span class="flex size-9 items-center justify-center rounded-full bg-brand-500/10 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300" aria-hidden="true">
                    <flux:icon.plus variant="mini" />
                </span>
                <div>
                    <h2 class="font-semibold text-zinc-900 dark:text-white">{{ __('Add a card') }}</h2>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Write the question, then the answer.') }}</p>
                </div>
            </div>

            {{-- Shaped like a flashcard: question on top, answer underneath --}}
            <div class="overflow-hidden rounded-2xl border border-zinc-200 dark:border-zinc-700">
                <div class="bg-zinc-50/60 p-3 dark:bg-zinc-800/30">
                    <flux:textarea id="new-card-front" wire:model="newCard.front" :label="__('Question')" rows="3" :placeholder="__('e.g. What is the powerhouse of the cell?')" />
                </div>
                <div class="relative border-t border-dashed border-zinc-200 p-3 dark:border-zinc-700">
                    <flux:textarea wire:model="newCard.back" :label="__('Answer')" rows="3" :placeholder="__('e.g. The mitochondria')" />
                </div>
            </div>

            <div class="mt-4 flex items-center justify-between gap-3">
                <p class="hidden text-xs text-zinc-400 sm:block dark:text-zinc-500">
                    <kbd class="rounded border border-zinc-200 bg-zinc-50 px-1.5 py-0.5 font-sans text-[11px] dark:border-zinc-700 dark:bg-zinc-800">Ctrl</kbd>
                    +
                    <kbd class="rounded border border-zinc-200 bg-zinc-50 px-1.5 py-0.5 font-sans text-[11px] dark:border-zinc-700 dark:bg-zinc-800">Enter</kbd>
                    {{ __('to add') }}
                </p>
                <flux:button type="submit" variant="primary" icon="plus" class="w-full sm:w-auto" data-test="add-card-button">
                    {{ __('Add card') }}
                </flux:button>
            </div>
        </form>

        {{-- The cards --}}
        <section
            x-data="{
                q: '',
                matches(text) { return this.q.trim() === '' || text.includes(this.q.trim().toLowerCase()); },
                get shown() { return [...(this.$refs.list?.children ?? [])].filter((li) => this.matches(li.dataset.search ?? '')).length; },
            }"
            class="@container min-w-0"
        >
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-serif text-2xl font-medium text-zinc-900 dark:text-white">
                    {{ trans_choice(':count card|:count cards', $stats['total']) }}
                </h2>

                @if ($stats['total'] > 1)
                    <div class="w-full sm:w-64">
                        <flux:input x-model="q" icon="magnifying-glass" size="sm" :placeholder="__('Search cards')" clearable :aria-label="__('Search cards')" data-test="card-search" />
                    </div>
                @endif
            </div>

            @if ($this->cards->isEmpty())
                <div class="flex flex-col items-center rounded-3xl border border-dashed border-zinc-300 bg-white/50 px-6 py-14 text-center dark:border-zinc-700 dark:bg-zinc-900/40">
                    {{-- A little stack of blank cards --}}
                    <div class="relative mb-6 h-20 w-28" aria-hidden="true">
                        <span class="absolute inset-0 -rotate-6 rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800"></span>
                        <span class="absolute inset-0 rotate-3 rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800"></span>
                        <span class="absolute inset-0 flex items-center justify-center rounded-xl border border-brand-500/30 bg-white shadow-md dark:bg-zinc-800">
                            <flux:icon.question-mark-circle class="size-8 text-brand-500 dark:text-brand-300" />
                        </span>
                    </div>
                    <h3 class="font-serif text-2xl font-medium text-zinc-900 dark:text-white">{{ __('No cards yet') }}</h3>
                    <p class="mt-1 max-w-sm text-sm text-zinc-500 dark:text-zinc-400">{{ __('This reviewer has no cards yet. Write your first one, or let AI make them from your notes.') }}</p>
                    <div class="mt-5 flex flex-wrap justify-center gap-2">
                        <flux:button icon="pencil" x-on:click="document.getElementById('new-card-front')?.focus()">{{ __('Write your first card') }}</flux:button>
                        <flux:button variant="primary" icon="sparkles" :href="route('decks.generate', $deck)" wire:navigate>{{ __('Generate with AI') }}</flux:button>
                    </div>
                </div>
            @else
                <ol x-ref="list" class="space-y-3">
                    @foreach ($this->cards as $card)
                        @php
                            $isDue = ! $card->isNew() && $card->due_at->lte(now());
                        @endphp
                        <li
                            wire:key="card-{{ $card->id }}"
                            data-search="{{ \Illuminate\Support\Str::lower($card->front.' '.$card->back) }}"
                            x-show="matches($el.dataset.search)"
                            @class([
                                'group/card relative rounded-2xl border bg-white transition dark:bg-zinc-900',
                                'border-brand-500/50 shadow-lg shadow-brand-500/10 ring-4 ring-brand-500/10' => $editingCardId === $card->id,
                                'border-zinc-200 hover:border-brand-500/30 hover:shadow-md hover:shadow-zinc-950/5 dark:border-zinc-700/70 dark:hover:border-brand-400/30' => $editingCardId !== $card->id,
                            ])
                        >
                            @if ($editingCardId === $card->id)
                                <form wire:submit="updateCard" class="space-y-4 p-4 sm:p-5" x-on:keydown.ctrl.enter.prevent="$wire.updateCard()" x-on:keydown.meta.enter.prevent="$wire.updateCard()" x-on:keydown.escape="$wire.cancelEditing()">
                                    <p class="flex items-center gap-2 text-xs font-semibold tracking-wide text-brand-600 uppercase dark:text-brand-300">
                                        <flux:icon.pencil-square variant="micro" /> {{ __('Editing card :n', ['n' => $loop->iteration]) }}
                                    </p>
                                    <div class="grid gap-4 @xl:grid-cols-2">
                                        <flux:textarea wire:model="editCard.front" :label="__('Question')" rows="3" autofocus />
                                        <flux:textarea wire:model="editCard.back" :label="__('Answer')" rows="3" />
                                    </div>
                                    <div class="flex justify-end gap-2">
                                        <flux:button variant="ghost" wire:click="cancelEditing">{{ __('Cancel') }}</flux:button>
                                        <flux:button type="submit" variant="primary" icon="check" data-test="save-card-button">{{ __('Save') }}</flux:button>
                                    </div>
                                </form>
                            @else
                                <div class="flex items-start gap-4 p-4 sm:p-5">
                                    <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-xs font-semibold tabular-nums text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400" aria-hidden="true">
                                        {{ $loop->iteration }}
                                    </span>

                                    <div class="grid min-w-0 flex-1 gap-3 @xl:grid-cols-2 @xl:gap-6">
                                        <div class="min-w-0">
                                            <p class="text-[11px] font-semibold tracking-wider text-brand-500 uppercase dark:text-brand-300">{{ __('Question') }}</p>
                                            <p class="mt-0.5 font-medium break-words whitespace-pre-line text-zinc-900 dark:text-zinc-100">{{ $card->front }}</p>
                                        </div>
                                        <div class="min-w-0 @xl:border-s @xl:border-dashed @xl:border-zinc-200 @xl:ps-6 dark:@xl:border-zinc-700">
                                            <p class="text-[11px] font-semibold tracking-wider text-zinc-400 uppercase dark:text-zinc-500">{{ __('Answer') }}</p>
                                            <p class="mt-0.5 break-words whitespace-pre-line text-zinc-600 dark:text-zinc-300">{{ $card->back }}</p>
                                        </div>
                                    </div>

                                    <div class="flex w-20 shrink-0 flex-col items-end gap-2 @xl:w-36">
                                        {{-- Where the card is in the review schedule --}}
                                        @if ($card->isNew())
                                            <span class="rounded-full bg-brand-500/10 px-2 py-0.5 text-[11px] font-semibold text-brand-600 dark:bg-brand-500/15 dark:text-brand-300" data-test="card-status">{{ __('New') }}</span>
                                        @elseif ($isDue)
                                            <span class="rounded-full bg-amber-400/15 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:text-amber-300" data-test="card-status">{{ __('Due now') }}</span>
                                        @else
                                            <span class="rounded-full bg-green-500/10 px-2 py-0.5 text-end text-[11px] font-semibold text-green-700 dark:bg-green-500/15 dark:text-green-300" title="{{ $card->due_at->toDayDateTimeString() }}" data-test="card-status">
                                                {{ __('Due :when', ['when' => $card->due_at->diffForHumans(['options' => \Carbon\CarbonInterface::ROUND])]) }}
                                            </span>
                                        @endif

                                        <div class="flex gap-0.5 opacity-100 transition sm:opacity-0 sm:group-hover/card:opacity-100 sm:group-focus-within/card:opacity-100">
                                            <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="startEditing({{ $card->id }})" :aria-label="__('Edit card')" />
                                            <flux:button
                                                size="sm"
                                                variant="ghost"
                                                icon="trash"
                                                class="hover:text-red-600! dark:hover:text-red-400!"
                                                x-on:click="$dispatch('confirm-action', {
                                                    title: @js(__('Move this card to the trash?')),
                                                    message: @js(__('You can restore it from the Trash page.')),
                                                    confirm: @js(__('Move to trash')),
                                                    run: () => $wire.deleteCard({{ $card->id }}),
                                                })"
                                                :aria-label="__('Delete card')"
                                            />
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ol>

                <p x-show="shown === 0" x-cloak class="rounded-2xl border border-dashed border-zinc-300 px-6 py-10 text-center text-sm text-zinc-500 dark:border-zinc-700 dark:text-zinc-400" data-test="no-search-results">
                    {{ __('No cards match your search.') }}
                </p>
            @endif
        </section>
    </div>
</div>
