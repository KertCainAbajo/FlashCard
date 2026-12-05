<?php

use App\Models\Card;
use App\Models\Deck;
use App\Services\Trash;
use App\Support\ActionLimit;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Trash')] class extends Component {
    use WithPagination;

    private const CARDS_PER_PAGE = 30;

    /**
     * @return Collection<int, Deck>
     */
    #[Computed]
    public function decks(): Collection
    {
        return app(Trash::class)->decks(Auth::user());
    }

    /**
     * @return LengthAwarePaginator<int, Card>
     */
    #[Computed]
    public function cards(): LengthAwarePaginator
    {
        return app(Trash::class)->cards(Auth::user())->paginate(self::CARDS_PER_PAGE);
    }

    #[Computed]
    public function total(): int
    {
        return $this->decks->count() + $this->cards->total();
    }

    public function restoreDeck(int $deckId, Trash $trash): void
    {
        if (! ActionLimit::attempt('trash')) {
            return;
        }

        $deck = $trash->findDeck(Auth::user(), $deckId);
        $this->authorize('restore', $deck);

        $trash->restoreDeck($deck);

        $this->refreshLists();
        Flux::toast(variant: 'success', text: __('":title" was restored.', ['title' => $deck->title]));
    }

    public function deleteDeckForever(int $deckId, Trash $trash): void
    {
        if (! ActionLimit::attempt('trash')) {
            return;
        }

        $deck = $trash->findDeck(Auth::user(), $deckId);
        $this->authorize('forceDelete', $deck);

        $trash->forceDeleteDeck($deck);

        $this->refreshLists();
        Flux::toast(text: __('":title" was deleted permanently.', ['title' => $deck->title]));
    }

    public function restoreCard(int $cardId, Trash $trash): void
    {
        if (! ActionLimit::attempt('trash')) {
            return;
        }

        $card = $trash->findCard(Auth::user(), $cardId);
        $this->authorize('update', $card->deck);

        $trash->restoreCard($card);

        $this->refreshLists();
        Flux::toast(variant: 'success', text: __('Card restored to ":title".', ['title' => $card->deck->title]));
    }

    public function deleteCardForever(int $cardId, Trash $trash): void
    {
        if (! ActionLimit::attempt('trash')) {
            return;
        }

        $card = $trash->findCard(Auth::user(), $cardId);
        $this->authorize('update', $card->deck);

        $trash->forceDeleteCard($card);

        $this->refreshLists();
        Flux::toast(text: __('Card deleted permanently.'));
    }

    public function restoreAll(Trash $trash): void
    {
        if (! ActionLimit::attempt('trash')) {
            return;
        }

        $restored = $trash->restoreAll(Auth::user());

        $this->refreshLists();
        Flux::toast(variant: 'success', text: trans_choice(':count item restored.|:count items restored.', $restored));
    }

    public function emptyTrash(Trash $trash): void
    {
        if (! ActionLimit::attempt('trash')) {
            return;
        }

        $deleted = $trash->empty(Auth::user());

        $this->refreshLists();
        Flux::modal('confirm-empty-trash')->close();
        Flux::toast(text: trans_choice(':count item deleted permanently.|:count items deleted permanently.', $deleted));
    }

    private function refreshLists(): void
    {
        unset($this->decks, $this->cards, $this->total);

        // Stay on a page that still has cards after removing the last one on it.
        if ($this->cards->isEmpty() && $this->getPage() > 1) {
            $this->setPage(max(1, $this->cards->lastPage()));
            unset($this->cards);
        }
    }
}; ?>

@php
    $deckCount = $this->decks->count();
    $cardCount = $this->cards->total();
    $both = $deckCount > 0 && $cardCount > 0;
@endphp

<div class="mx-auto flex w-full max-w-6xl flex-col gap-8" x-data="{ show: 'all' }">
    {{-- Header: what the trash is, how much is in it, and the bulk actions --}}
    <header class="relative overflow-hidden rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm sm:p-8 dark:border-zinc-700/70 dark:bg-zinc-900">
        <div aria-hidden="true" class="pointer-events-none absolute -end-24 -top-28 size-80 rounded-full bg-red-500/5 blur-3xl dark:bg-red-500/10"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-6">
            <div class="flex min-w-0 items-start gap-4">
                <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-zinc-100 text-zinc-500 shadow-inner dark:bg-zinc-800 dark:text-zinc-300" aria-hidden="true">
                    <flux:icon.trash class="size-7" />
                </span>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold tracking-[0.18em] text-brand-600 uppercase dark:text-brand-300">{{ __('Clean-up') }}</p>
                    <h1 class="font-serif text-3xl font-medium tracking-tight text-zinc-900 sm:text-4xl dark:text-white">{{ __('Trash') }}</h1>
                    <p class="mt-1 max-w-xl text-zinc-500 dark:text-zinc-400">{{ __('Reviewers and cards you deleted. Restore them, or delete them permanently.') }}</p>
                </div>
            </div>

            @if ($this->total > 0)
                <div class="flex flex-wrap gap-2">
                    <flux:button icon="arrow-uturn-left" wire:click="restoreAll" data-test="restore-all-button">
                        {{ __('Restore all') }}
                    </flux:button>
                    <flux:modal.trigger name="confirm-empty-trash">
                        <flux:button variant="danger" icon="trash" data-test="empty-trash-button">
                            {{ __('Delete all') }}
                        </flux:button>
                    </flux:modal.trigger>
                </div>
            @endif
        </div>

        @if ($this->total > 0)
            <div class="relative mt-6 flex flex-wrap items-center gap-2 text-sm">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-zinc-100 px-3 py-1 font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200" data-test="trash-count">
                    {{ trans_choice(':count item|:count items', $this->total) }}
                </span>
                <span class="inline-flex items-center gap-1.5 text-zinc-500 dark:text-zinc-400">
                    <flux:icon.shield-check variant="micro" class="text-green-600 dark:text-green-400" />
                    {{ __('Nothing here is gone until you delete it permanently.') }}
                </span>
            </div>
        @endif
    </header>

    @if ($this->total === 0)
        <div class="flex flex-col items-center rounded-3xl border border-dashed border-zinc-300 bg-white/50 px-6 py-16 text-center dark:border-zinc-700 dark:bg-zinc-900/40" data-test="trash-empty">
            <span class="mb-5 flex size-16 items-center justify-center rounded-full bg-green-500/10 text-green-600 dark:text-green-400" aria-hidden="true">
                <flux:icon.sparkles class="size-8" />
            </span>
            <h2 class="font-serif text-2xl font-medium text-zinc-900 dark:text-white">{{ __('The trash is empty') }}</h2>
            <p class="mt-1 max-w-sm text-sm text-zinc-500 dark:text-zinc-400">{{ __('Reviewers and cards you delete will appear here.') }}</p>
            <flux:button class="mt-5" icon="rectangle-stack" :href="route('dashboard')" wire:navigate>{{ __('Back to My Reviewers') }}</flux:button>
        </div>
    @else
        @if ($both)
            {{-- Show everything, or only one kind --}}
            <div class="-mb-3 inline-flex self-start rounded-xl bg-zinc-100 p-1 text-sm dark:bg-zinc-800" role="group" :aria-label="@js(__('Show'))" data-test="trash-filter">
                @foreach (['all' => __('All'), 'decks' => trans_choice(':count reviewer|:count reviewers', $deckCount), 'cards' => trans_choice(':count card|:count cards', $cardCount)] as $value => $label)
                    <button
                        type="button"
                        x-on:click="show = @js($value)"
                        x-bind:aria-pressed="show === @js($value)"
                        x-bind:class="show === @js($value) ? 'bg-white text-zinc-900 shadow-sm dark:bg-zinc-700 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-white'"
                        class="rounded-lg px-3 py-1.5 font-medium transition"
                    >{{ $label }}</button>
                @endforeach
            </div>
        @endif

        @if ($deckCount > 0)
            <section class="space-y-4" x-show="show !== 'cards'">
                <h2 class="flex items-baseline gap-2 font-serif text-2xl font-medium text-zinc-900 dark:text-white">
                    {{ __('Reviewers') }}
                    <span class="font-sans text-sm font-normal text-zinc-500 dark:text-zinc-400">{{ trans_choice(':count reviewer|:count reviewers', $deckCount) }}</span>
                </h2>

                <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($this->decks as $deck)
                        @php
                            // Built here, not inside the attribute: its double quotes would end x-on:click="...".
                            $forgetMessage = __('":title" and its cards will be gone for good. This cannot be undone.', ['title' => $deck->title]);
                        @endphp
                        <li wire:key="trashed-deck-{{ $deck->id }}" class="flex flex-col rounded-3xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700/70 dark:bg-zinc-900" data-test="trashed-deck-{{ $deck->id }}">
                            <div class="flex items-start gap-4">
                                <x-deck-monogram :deck="$deck" class="size-12 rounded-2xl text-xl opacity-60 grayscale" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-base font-semibold text-zinc-900 dark:text-white">{{ $deck->title }}</p>
                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ trans_choice(':count card|:count cards', $deck->cards_count) }}</p>
                                </div>
                            </div>

                            <p class="mt-4 inline-flex items-center gap-1.5 self-start rounded-full bg-zinc-100 px-2.5 py-1 text-xs text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                <flux:icon.clock variant="micro" />
                                {{ __('deleted :time', ['time' => $deck->deleted_at?->diffForHumans()]) }}
                            </p>

                            <div class="mt-5 flex gap-2 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                                <flux:button size="sm" variant="primary" icon="arrow-uturn-left" class="flex-1" wire:click="restoreDeck({{ $deck->id }})" data-test="restore-deck-{{ $deck->id }}">
                                    {{ __('Restore') }}
                                </flux:button>
                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="x-mark"
                                    class="hover:text-red-600! dark:hover:text-red-400!"
                                    x-on:click="$dispatch('confirm-action', {
                                        title: @js(__('Delete this reviewer permanently?')),
                                        message: @js($forgetMessage),
                                        confirm: @js(__('Delete permanently')),
                                        run: () => $wire.deleteDeckForever({{ $deck->id }}),
                                    })"
                                    data-test="delete-deck-forever-{{ $deck->id }}"
                                >
                                    {{ __('Delete permanently') }}
                                </flux:button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($cardCount > 0)
            <section class="space-y-4" x-show="show !== 'decks'">
                <h2 class="flex items-baseline gap-2 font-serif text-2xl font-medium text-zinc-900 dark:text-white">
                    {{ __('Cards') }}
                    <span class="font-sans text-sm font-normal text-zinc-500 dark:text-zinc-400">{{ trans_choice(':count card|:count cards', $cardCount) }}</span>
                </h2>

                <ul class="space-y-3">
                    @foreach ($this->cards as $card)
                        <li wire:key="trashed-card-{{ $card->id }}" class="rounded-2xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-5 dark:border-zinc-700/70 dark:bg-zinc-900" data-test="trashed-card-{{ $card->id }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="inline-flex min-w-0 items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                                    <x-deck-monogram :deck="$card->deck" class="size-5 rounded-md text-[11px]" />
                                    <span class="truncate">{{ __('From ":title"', ['title' => $card->deck->title]) }}</span>
                                    <span aria-hidden="true">&middot;</span>
                                    <span class="shrink-0">{{ __('deleted :time', ['time' => $card->deleted_at?->diffForHumans()]) }}</span>
                                </p>
                                <div class="flex gap-1">
                                    <flux:button size="sm" icon="arrow-uturn-left" wire:click="restoreCard({{ $card->id }})" data-test="restore-card-{{ $card->id }}">
                                        {{ __('Restore') }}
                                    </flux:button>
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="x-mark"
                                        class="hover:text-red-600! dark:hover:text-red-400!"
                                        x-on:click="$dispatch('confirm-action', {
                                            title: @js(__('Delete this card permanently?')),
                                            message: @js(__('This cannot be undone.')),
                                            confirm: @js(__('Delete permanently')),
                                            run: () => $wire.deleteCardForever({{ $card->id }}),
                                        })"
                                        data-test="delete-card-forever-{{ $card->id }}"
                                    >
                                        {{ __('Delete permanently') }}
                                    </flux:button>
                                </div>
                            </div>

                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                <div class="rounded-xl bg-zinc-50 p-3 dark:bg-zinc-800/50">
                                    <p class="text-[11px] font-semibold tracking-wide text-zinc-400 uppercase dark:text-zinc-500">{{ __('Question') }}</p>
                                    <p class="mt-1 line-clamp-3 font-medium break-words text-zinc-800 dark:text-white">{{ $card->front }}</p>
                                </div>
                                <div class="rounded-xl border border-dashed border-zinc-200 p-3 dark:border-zinc-700">
                                    <p class="text-[11px] font-semibold tracking-wide text-zinc-400 uppercase dark:text-zinc-500">{{ __('Answer') }}</p>
                                    <p class="mt-1 line-clamp-3 text-sm break-words text-zinc-600 dark:text-zinc-300">{{ $card->back }}</p>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                {{ $this->cards->links() }}
            </section>
        @endif
    @endif

    <flux:modal name="confirm-empty-trash" variant="bare" class="alert-dialog">
        <x-alert-panel tone="danger" icon="fire" :title="__('Delete everything in the trash?')">
            {{ trans_choice(':count item will be deleted permanently, including the cards inside deleted reviewers. This cannot be undone.|:count items will be deleted permanently, including the cards inside deleted reviewers. This cannot be undone.', $this->total) }}

            <x-slot:actions>
                <flux:modal.close>
                    <flux:button variant="filled" class="w-full">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" icon="trash" class="w-full sm:w-auto" wire:click="emptyTrash" data-test="confirm-empty-trash-button">
                    {{ __('Delete all permanently') }}
                </flux:button>
            </x-slot:actions>
        </x-alert-panel>
    </flux:modal>
</div>
