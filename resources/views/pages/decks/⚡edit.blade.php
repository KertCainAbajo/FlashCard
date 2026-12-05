<?php

use App\Livewire\Forms\DeckForm;
use App\Models\Deck;
use App\Support\ActionLimit;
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
        ActionLimit::hit('update-reviewer', 'form.title');

        $this->form->update($this->deck);

        Flux::toast(variant: 'success', text: __('Reviewer updated.'));

        $this->redirectRoute('decks.show', $this->deck, navigate: true);
    }

    public function render()
    {
        return $this->view()->title(__('Edit :title', ['title' => $this->deck->title]));
    }
}; ?>

<div class="mx-auto w-full max-w-5xl">
    <flux:breadcrumbs class="mb-4">
        <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>{{ __('My Reviewers') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item :href="route('decks.show', $deck)" wire:navigate>{{ $deck->title }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('Edit') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <div class="mb-8">
        <p class="text-xs font-semibold tracking-[0.18em] text-brand-500 uppercase dark:text-brand-300">{{ __('Reviewer settings') }}</p>
        <h1 class="mt-2 font-serif text-4xl font-medium tracking-tight text-zinc-900 dark:text-white">{{ __('Edit Reviewer') }}</h1>
        <p class="mt-1 text-zinc-500 dark:text-zinc-400">{{ __('Change the name or description. Your cards stay as they are.') }}</p>
    </div>

    @include('pages.decks.partials.form', ['submitLabel' => __('Save changes'), 'cancelUrl' => route('decks.show', $deck), 'deck' => $deck])
</div>
