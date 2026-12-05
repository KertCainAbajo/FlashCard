<?php

use App\Livewire\Forms\DeckForm;
use App\Models\Deck;
use App\Support\ActionLimit;
use App\Support\Quota;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('New Reviewer')] class extends Component {
    public DeckForm $form;

    public function mount(): void
    {
        $this->authorize('create', Deck::class);
    }

    public function save(): void
    {
        $this->authorize('create', Deck::class);
        ActionLimit::hit('create-reviewer', 'form.title');
        Quota::ensureCanAddReviewer(Auth::user(), 'form.title');

        $deck = $this->form->createFor(Auth::user());

        Flux::toast(variant: 'success', text: __('Reviewer created. Now add some cards!'));

        $this->redirectRoute('decks.show', $deck, navigate: true);
    }
}; ?>

<div class="mx-auto w-full max-w-5xl">
    <flux:breadcrumbs class="mb-4">
        <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>{{ __('My Reviewers') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('New Reviewer') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <div class="mb-8">
        <p class="text-xs font-semibold tracking-[0.18em] text-brand-500 uppercase dark:text-brand-300">{{ __('Step 1 of 3') }}</p>
        <h1 class="mt-2 font-serif text-4xl font-medium tracking-tight text-zinc-900 dark:text-white">{{ __('New Reviewer') }}</h1>
        <p class="mt-1 text-zinc-500 dark:text-zinc-400">{{ __('Give your reviewer a name. You can add cards next.') }}</p>
    </div>

    @include('pages.decks.partials.form', ['submitLabel' => __('Create Reviewer')])
</div>
