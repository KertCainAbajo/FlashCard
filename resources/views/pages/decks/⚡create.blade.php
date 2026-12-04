<?php

use App\Livewire\Forms\DeckForm;
use App\Models\Deck;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('New deck')] class extends Component {
    public DeckForm $form;

    public function mount(): void
    {
        $this->authorize('create', Deck::class);
    }

    public function save(): void
    {
        $this->authorize('create', Deck::class);

        $deck = $this->form->createFor(Auth::user());

        Flux::toast(variant: 'success', text: __('Deck created. Now add some cards!'));

        $this->redirectRoute('decks.show', $deck, navigate: true);
    }
}; ?>

<div class="mx-auto w-full max-w-xl">
    <flux:breadcrumbs class="mb-4">
        <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>{{ __('My decks') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('New deck') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <flux:heading size="xl" level="1">{{ __('New deck') }}</flux:heading>
    <flux:subheading>{{ __('Give your deck a name. You can add cards next.') }}</flux:subheading>

    @include('pages.decks.partials.form', ['submitLabel' => __('Create deck')])
</div>
