<?php

use App\Support\ActionLimit;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Title('Profile settings')] class extends Component {
    #[Validate('required|string|max:255')]
    public string $name = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
    }

    /**
     * Update the name of the currently authenticated user.
     * The email address comes from Google and cannot be changed here.
     */
    public function updateProfileInformation(): void
    {
        ActionLimit::hit('profile', 'name');
        $this->validate();

        Auth::user()->update(['name' => $this->name]);

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    /**
     * Reviewers and cards the user has (not counting the Trash), for the profile card.
     *
     * @return array{reviewers: int, cards: int}
     */
    #[Computed]
    public function counts(): array
    {
        $decks = Auth::user()->decks()->withCount('cards')->get();

        return ['reviewers' => $decks->count(), 'cards' => (int) $decks->sum('cards_count')];
    }
}; ?>

@php
    $user = auth()->user();
    $counts = $this->counts;
@endphp

<section class="mx-auto w-full max-w-6xl">
    @include('partials.settings-heading')

    <x-pages::settings.layout>
        {{-- Who you are --}}
        <div class="relative overflow-hidden rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700/70 dark:bg-zinc-900">
            <div aria-hidden="true" class="pointer-events-none absolute -start-20 -top-24 size-80 rounded-full bg-brand-500/15 blur-3xl"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -end-16 -bottom-28 size-72 rounded-full bg-brand-500/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center">
                <span class="flex size-20 shrink-0 items-center justify-center rounded-full bg-linear-to-br from-brand-400 to-brand-600 font-serif text-3xl font-medium text-white shadow-lg ring-4 shadow-brand-500/25 ring-white dark:ring-zinc-900" aria-hidden="true">
                    {{ $user->initials() }}
                </span>

                <div class="min-w-0 flex-1">
                    <h2 class="truncate font-serif text-2xl font-medium text-zinc-900 dark:text-white">{{ $user->name }}</h2>
                    <p class="truncate text-sm text-zinc-500 dark:text-zinc-400">{{ $user->email }}</p>
                    <div class="mt-3 flex flex-wrap gap-2 text-xs font-medium">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-zinc-200 bg-white px-2.5 py-1 text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                            <svg viewBox="0 0 24 24" class="size-3.5" aria-hidden="true"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.27-4.74 3.27-8.1z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84A11 11 0 0 0 12 23z"/><path fill="#FBBC05" d="M5.84 14.09A6.6 6.6 0 0 1 5.5 12c0-.73.13-1.43.34-2.09V7.07H2.18A11 11 0 0 0 1 12c0 1.77.42 3.45 1.18 4.93l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1A11 11 0 0 0 2.18 7.07l3.66 2.84C6.71 7.31 9.14 5.38 12 5.38z"/></svg>
                            {{ __('Signed in with Google') }}
                        </span>
                        @if ($user->created_at)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-zinc-100 px-2.5 py-1 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                <flux:icon.calendar variant="micro" /> {{ __('Member since :date', ['date' => $user->created_at->translatedFormat('F Y')]) }}
                            </span>
                        @endif
                    </div>
                </div>

                <dl class="grid shrink-0 grid-cols-2 gap-2 text-center">
                    <div class="rounded-2xl bg-zinc-50 px-4 py-2.5 dark:bg-zinc-800/50">
                        <dd class="text-xl font-semibold tabular-nums text-zinc-900 dark:text-white" data-test="profile-reviewers">{{ $counts['reviewers'] }}</dd>
                        <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ trans_choice('reviewer|reviewers', $counts['reviewers']) }}</dt>
                    </div>
                    <div class="rounded-2xl bg-zinc-50 px-4 py-2.5 dark:bg-zinc-800/50">
                        <dd class="text-xl font-semibold tabular-nums text-zinc-900 dark:text-white" data-test="profile-cards">{{ $counts['cards'] }}</dd>
                        <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ trans_choice('card|cards', $counts['cards']) }}</dt>
                    </div>
                </dl>
            </div>
        </div>

        {{-- Name --}}
        <x-settings-section icon="identification" :title="__('Your name')" :description="__('Shown in the app, for example in your greeting on My Reviewers.')">
            <form wire:submit="updateProfileInformation" class="flex flex-col gap-3 sm:flex-row sm:items-start">
                <div class="flex-1">
                    <flux:input wire:model="name" :label="__('Name')" type="text" required autocomplete="name" />
                </div>
                <flux:button variant="primary" type="submit" icon="check" class="sm:mt-6.5" data-test="update-profile-button">
                    {{ __('Save') }}
                </flux:button>
            </form>
        </x-settings-section>

        {{-- Sign-in --}}
        <x-settings-section icon="key" :title="__('Sign-in')" :description="__('How you log in to ACADECARDS.')">
            <flux:input
                :value="$user->email"
                :label="__('Email')"
                icon="envelope"
                type="email"
                readonly
                data-test="profile-email"
            />
            <p class="mt-3 flex items-start gap-2 text-sm text-zinc-500 dark:text-zinc-400">
                <flux:icon.lock-closed variant="micro" class="mt-0.5 shrink-0" />
                {{ __('You log in with this Google account, so the email cannot be changed here. There is no password to remember.') }}
            </p>
        </x-settings-section>

        <livewire:pages::settings.delete-user-form />
    </x-pages::settings.layout>
</section>
