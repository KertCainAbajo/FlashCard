<?php

use App\Livewire\Forms\CardForm;
use App\Models\Card;
use App\Models\Deck;
use Flux\Flux;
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

    public function addCard(): void
    {
        $this->authorize('update', $this->deck);

        $this->newCard->createIn($this->deck);

        $this->newCard->reset();
        unset($this->cards);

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

        $this->editCard->update($this->findCard((int) $this->editingCardId));

        $this->cancelEditing();
        unset($this->cards);

        Flux::toast(variant: 'success', text: __('Card updated.'));
    }

    public function deleteCard(int $cardId): void
    {
        $this->authorize('update', $this->deck);

        $this->findCard($cardId)->delete();

        if ($this->editingCardId === $cardId) {
            $this->cancelEditing();
        }

        unset($this->cards);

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

<div class="flex w-full flex-col gap-6">
    <div>
        <flux:breadcrumbs class="mb-4">
            <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>{{ __('My Reviewers') }}</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ $deck->title }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <flux:heading size="xl" level="1" class="break-words">{{ $deck->title }}</flux:heading>
                @if ($deck->description)
                    <flux:text class="mt-1 break-words">{{ $deck->description }}</flux:text>
                @endif
            </div>

            <div class="flex flex-wrap gap-2">
                <flux:button icon="pencil-square" :href="route('decks.edit', $deck)" wire:navigate>
                    {{ __('Edit Reviewer') }}
                </flux:button>
                <flux:button icon="sparkles" :href="route('decks.generate', $deck)" wire:navigate data-test="generate-with-ai-button">
                    {{ __('Generate with AI') }}
                </flux:button>
                <flux:button variant="primary" icon="academic-cap" :href="route('decks.study', $deck)" wire:navigate>
                    {{ __('Study') }}
                </flux:button>
            </div>
        </div>
    </div>

    {{-- Add a card --}}
    <form wire:submit="addCard" class="rounded-xl border border-zinc-200 p-4 sm:p-5 dark:border-zinc-700">
        <flux:heading size="lg" class="mb-4">{{ __('Add a card') }}</flux:heading>

        <div class="grid gap-4 md:grid-cols-2">
            <flux:textarea id="new-card-front" wire:model="newCard.front" :label="__('Front')" rows="3" :placeholder="__('Question or term')" />
            <flux:textarea wire:model="newCard.back" :label="__('Back')" rows="3" :placeholder="__('Answer or definition')" />
        </div>

        <div class="mt-4 flex justify-end">
            <flux:button type="submit" variant="primary" icon="plus" data-test="add-card-button">
                {{ __('Add card') }}
            </flux:button>
        </div>
    </form>

    {{-- Card list --}}
    <div>
        <flux:heading size="lg" class="mb-3">
            {{ trans_choice(':count card|:count cards', $this->cards->count()) }}
        </flux:heading>

        @if ($this->cards->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 px-6 py-10 text-center dark:border-zinc-600">
                <flux:text>{{ __('This reviewer has no cards yet. Use the form above to add your first one.') }}</flux:text>
            </div>
        @else
            <ul class="space-y-3">
                @foreach ($this->cards as $card)
                    <li wire:key="card-{{ $card->id }}" class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                        @if ($editingCardId === $card->id)
                            <form wire:submit="updateCard" class="space-y-4">
                                <div class="grid gap-4 md:grid-cols-2">
                                    <flux:textarea wire:model="editCard.front" :label="__('Front')" rows="3" autofocus />
                                    <flux:textarea wire:model="editCard.back" :label="__('Back')" rows="3" />
                                </div>
                                <div class="flex justify-end gap-2">
                                    <flux:button variant="ghost" wire:click="cancelEditing">{{ __('Cancel') }}</flux:button>
                                    <flux:button type="submit" variant="primary" data-test="save-card-button">{{ __('Save') }}</flux:button>
                                </div>
                            </form>
                        @else
                            <div class="flex items-start gap-3">
                                <div class="grid min-w-0 flex-1 gap-3 md:grid-cols-2">
                                    <div class="min-w-0">
                                        <flux:text size="sm" class="text-xs uppercase tracking-wide">{{ __('Front') }}</flux:text>
                                        <p class="whitespace-pre-line break-words text-zinc-800 dark:text-zinc-100">{{ $card->front }}</p>
                                    </div>
                                    <div class="min-w-0">
                                        <flux:text size="sm" class="text-xs uppercase tracking-wide">{{ __('Back') }}</flux:text>
                                        <p class="whitespace-pre-line break-words text-zinc-800 dark:text-zinc-100">{{ $card->back }}</p>
                                    </div>
                                </div>

                                <div class="flex shrink-0 gap-1">
                                    <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="startEditing({{ $card->id }})" :aria-label="__('Edit card')" />
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="trash"
                                        wire:click="deleteCard({{ $card->id }})"
                                        wire:confirm="{{ __('Move this card to the trash? You can restore it from the Trash page.') }}"
                                        :aria-label="__('Delete card')"
                                    />
                                </div>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
