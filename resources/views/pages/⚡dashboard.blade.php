<?php

use App\Models\Deck;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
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
        unset($this->decks, $this->deletingDeck);

        Flux::modal('confirm-deck-deletion')->close();
        Flux::toast(variant: 'success', text: __('Reviewer moved to the trash.'));
    }

    private function findOwnDeck(int $deckId): Deck
    {
        return Auth::user()->decks()->findOrFail($deckId);
    }
}; ?>

<div class="flex w-full flex-1 flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('My Reviewers') }}</flux:heading>
            <flux:subheading>{{ __('Create reviewers with flashcards and study them.') }}</flux:subheading>
        </div>

        <flux:button variant="primary" icon="plus" :href="route('decks.create')" wire:navigate data-test="new-deck-button">
            {{ __('New Reviewer') }}
        </flux:button>
    </div>

    @if ($this->decks->isEmpty())
        <div class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-zinc-300 px-6 py-16 text-center dark:border-zinc-600">
            <flux:icon.rectangle-stack class="size-10 text-zinc-400" />
            <flux:heading size="lg">{{ __('No reviewers yet') }}</flux:heading>
            <flux:text>{{ __('Create your first reviewer to start adding flashcards.') }}</flux:text>
            <flux:button variant="primary" icon="plus" :href="route('decks.create')" wire:navigate class="mt-2">
                {{ __('Create a reviewer') }}
            </flux:button>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($this->decks as $deck)
                <div wire:key="deck-{{ $deck->id }}" class="flex flex-col gap-4 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('decks.show', $deck) }}" wire:navigate class="block">
                            <flux:heading size="lg" class="truncate hover:underline">{{ $deck->title }}</flux:heading>
                        </a>
                        @if ($deck->description)
                            <flux:text class="mt-1 line-clamp-2">{{ $deck->description }}</flux:text>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <flux:badge size="sm" icon="rectangle-stack">
                            {{ trans_choice(':count card|:count cards', $deck->cards_count) }}
                        </flux:badge>
                        @if ($deck->due_cards_count > 0)
                            <flux:badge size="sm" color="amber" icon="clock" data-test="deck-due-count">
                                {{ __(':count due', ['count' => $deck->due_cards_count]) }}
                            </flux:badge>
                        @endif
                        @if ($deck->new_cards_count > 0)
                            <flux:badge size="sm" color="sky" icon="sparkles">
                                {{ __(':count new', ['count' => $deck->new_cards_count]) }}
                            </flux:badge>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($deck->studyableCount() > 0)
                            <flux:button size="sm" variant="primary" icon="academic-cap" :href="route('decks.study', $deck)" wire:navigate>
                                {{ __('Study now') }}
                            </flux:button>
                        @else
                            <flux:button size="sm" icon="check" :href="route('decks.study', $deck)" wire:navigate>
                                {{ __('All caught up') }}
                            </flux:button>
                        @endif
                        <flux:button size="sm" icon="eye" :href="route('decks.show', $deck)" wire:navigate>
                            {{ __('Cards') }}
                        </flux:button>

                        <flux:spacer />

                        <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('decks.edit', $deck)" wire:navigate :aria-label="__('Edit :title', ['title' => $deck->title])" />
                        <flux:button size="sm" variant="ghost" icon="trash" wire:click="confirmDelete({{ $deck->id }})" :aria-label="__('Delete :title', ['title' => $deck->title])" data-test="delete-deck-{{ $deck->id }}" />
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <flux:modal name="confirm-deck-deletion" class="max-w-lg">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Move this reviewer to the trash?') }}</flux:heading>
                <flux:subheading>
                    @if ($this->deletingDeck)
                        {{ trans_choice('":title" and its :count card will be moved to the trash. You can restore it from the Trash page.|":title" and its :count cards will be moved to the trash. You can restore them from the Trash page.', $this->deletingDeck->cards_count, ['title' => $this->deletingDeck->title]) }}
                    @endif
                </flux:subheading>
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>

                <flux:button variant="danger" icon="trash" wire:click="deleteDeck" data-test="confirm-delete-deck-button">
                    {{ __('Move to trash') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
