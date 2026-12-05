<?php

use App\Livewire\Forms\DeckForm;
use App\Models\Deck;
use Flux\Flux;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public Deck $deck;

    public DeckForm $form;

    public function mount(Deck $deck): void
    {
        $this->authorize('update', $deck);

        $this->deck = $deck;
        $this->form->fillFrom($deck);
    }

    public function save(): void
    {
        $this->authorize('update', $this->deck);

        $this->form->update($this->deck);

        Flux::toast(variant: 'success', text: __('Reviewer updated.'));

        $this->redirectRoute('decks.show', $this->deck, navigate: true);
    }

    public function render()
    {
        return $this->view()->title(__('Edit :title', ['title' => $this->deck->title]));
    }
}; ?>

<div class="mx-auto w-full max-w-xl">
    <flux:breadcrumbs class="mb-4">
        <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>{{ __('My Reviewers') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item :href="route('decks.show', $deck)" wire:navigate>{{ $deck->title }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('Edit') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <flux:heading size="xl" level="1">{{ __('Edit Reviewer') }}</flux:heading>

    @include('pages.decks.partials.form', ['submitLabel' => __('Save changes'), 'cancelUrl' => route('decks.show', $deck)])
</div>
