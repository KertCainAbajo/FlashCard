<?php

use App\Models\Card;
use App\Models\Deck;
use App\Services\Trash;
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
        $deck = $trash->findDeck(Auth::user(), $deckId);
        $this->authorize('restore', $deck);

        $trash->restoreDeck($deck);

        $this->refreshLists();
        Flux::toast(variant: 'success', text: __('":title" was restored.', ['title' => $deck->title]));
    }

    public function deleteDeckForever(int $deckId, Trash $trash): void
    {
        $deck = $trash->findDeck(Auth::user(), $deckId);
        $this->authorize('forceDelete', $deck);

        $trash->forceDeleteDeck($deck);

        $this->refreshLists();
        Flux::toast(text: __('":title" was deleted forever.', ['title' => $deck->title]));
    }

    public function restoreCard(int $cardId, Trash $trash): void
    {
        $card = $trash->findCard(Auth::user(), $cardId);
        $this->authorize('update', $card->deck);

        $trash->restoreCard($card);

        $this->refreshLists();
        Flux::toast(variant: 'success', text: __('Card restored to ":title".', ['title' => $card->deck->title]));
    }

    public function deleteCardForever(int $cardId, Trash $trash): void
    {
        $card = $trash->findCard(Auth::user(), $cardId);
        $this->authorize('update', $card->deck);

        $trash->forceDeleteCard($card);

        $this->refreshLists();
        Flux::toast(text: __('Card deleted forever.'));
    }

    public function restoreAll(Trash $trash): void
    {
        $restored = $trash->restoreAll(Auth::user());

        $this->refreshLists();
        Flux::toast(variant: 'success', text: trans_choice(':count item restored.|:count items restored.', $restored));
    }

    public function emptyTrash(Trash $trash): void
    {
        $deleted = $trash->empty(Auth::user());

        $this->refreshLists();
        Flux::modal('confirm-empty-trash')->close();
        Flux::toast(text: trans_choice(':count item deleted forever.|:count items deleted forever.', $deleted));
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

<div class="flex w-full flex-1 flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Trash') }}</flux:heading>
            <flux:subheading>{{ __('Reviewers and cards you deleted. Restore them, or delete them forever.') }}</flux:subheading>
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

    @if ($this->total === 0)
        <div class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-zinc-300 px-6 py-16 text-center dark:border-zinc-600" data-test="trash-empty">
            <flux:icon.trash class="size-10 text-zinc-400" />
            <flux:heading size="lg">{{ __('The trash is empty') }}</flux:heading>
            <flux:text>{{ __('Reviewers and cards you delete will appear here.') }}</flux:text>
        </div>
    @else
        @if ($this->decks->isNotEmpty())
            <section class="space-y-3">
                <flux:heading size="lg">{{ trans_choice(':count reviewer|:count reviewers', $this->decks->count()) }}</flux:heading>

                <ul class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 bg-white dark:divide-zinc-700 dark:border-zinc-700 dark:bg-zinc-900">
                    @foreach ($this->decks as $deck)
                        <li wire:key="trashed-deck-{{ $deck->id }}" class="flex flex-wrap items-center gap-3 p-4" data-test="trashed-deck-{{ $deck->id }}">
                            <flux:icon.rectangle-stack class="size-5 shrink-0 text-zinc-400" />
                            <div class="min-w-0 flex-1">
                                <div class="truncate font-medium text-zinc-800 dark:text-white">{{ $deck->title }}</div>
                                <flux:text size="sm">
                                    {{ trans_choice(':count card|:count cards', $deck->cards_count) }}
                                    · {{ __('deleted :time', ['time' => $deck->deleted_at?->diffForHumans()]) }}
                                </flux:text>
                            </div>
                            <div class="flex gap-2">
                                <flux:button size="sm" icon="arrow-uturn-left" wire:click="restoreDeck({{ $deck->id }})" data-test="restore-deck-{{ $deck->id }}">
                                    {{ __('Restore') }}
                                </flux:button>
                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="x-mark"
                                    x-on:click="$dispatch('confirm-action', {
                                        title: @js(__('Delete this reviewer forever?')),
                                        message: @js(__('":title" and its cards will be gone for good. This cannot be undone.', ['title' => $deck->title])),
                                        confirm: @js(__('Delete forever')),
                                        run: () => $wire.deleteDeckForever({{ $deck->id }}),
                                    })"
                                    data-test="delete-deck-forever-{{ $deck->id }}"
                                >
                                    {{ __('Delete forever') }}
                                </flux:button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($this->cards->total() > 0)
            <section class="space-y-3">
                <flux:heading size="lg">{{ trans_choice(':count card|:count cards', $this->cards->total()) }}</flux:heading>

                <ul class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 bg-white dark:divide-zinc-700 dark:border-zinc-700 dark:bg-zinc-900">
                    @foreach ($this->cards as $card)
                        <li wire:key="trashed-card-{{ $card->id }}" class="flex flex-wrap items-center gap-3 p-4" data-test="trashed-card-{{ $card->id }}">
                            <div class="min-w-0 flex-1">
                                <div class="line-clamp-2 font-medium text-zinc-800 dark:text-white">{{ $card->front }}</div>
                                <flux:text size="sm" class="line-clamp-1">{{ $card->back }}</flux:text>
                                <flux:text size="sm" class="mt-1">
                                    {{ __('From ":title"', ['title' => $card->deck->title]) }}
                                    · {{ __('deleted :time', ['time' => $card->deleted_at?->diffForHumans()]) }}
                                </flux:text>
                            </div>
                            <div class="flex gap-2">
                                <flux:button size="sm" icon="arrow-uturn-left" wire:click="restoreCard({{ $card->id }})" data-test="restore-card-{{ $card->id }}">
                                    {{ __('Restore') }}
                                </flux:button>
                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="x-mark"
                                    x-on:click="$dispatch('confirm-action', {
                                        title: @js(__('Delete this card forever?')),
                                        message: @js(__('This cannot be undone.')),
                                        confirm: @js(__('Delete forever')),
                                        run: () => $wire.deleteCardForever({{ $card->id }}),
                                    })"
                                    data-test="delete-card-forever-{{ $card->id }}"
                                >
                                    {{ __('Delete forever') }}
                                </flux:button>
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
            {{ trans_choice(':count item will be deleted forever, including the cards inside deleted reviewers. This cannot be undone.|:count items will be deleted forever, including the cards inside deleted reviewers. This cannot be undone.', $this->total) }}

            <x-slot:actions>
                <flux:modal.close>
                    <flux:button variant="filled" class="w-full">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" icon="trash" class="w-full sm:w-auto" wire:click="emptyTrash" data-test="confirm-empty-trash-button">
                    {{ __('Delete all forever') }}
                </flux:button>
            </x-slot:actions>
        </x-alert-panel>
    </flux:modal>
</div>
