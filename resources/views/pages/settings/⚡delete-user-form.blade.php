<?php

use Livewire\Component;

new class extends Component {}; ?>

<x-settings-section tone="danger" icon="exclamation-triangle" :title="__('Danger zone')" :description="__('Delete your account and everything in it.')">
    <div class="flex flex-col gap-4 rounded-2xl border border-red-100 bg-red-50/60 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-red-500/15 dark:bg-red-500/[0.06]">
        <div class="text-sm">
            <p class="font-semibold text-zinc-900 dark:text-white">{{ __('Delete account') }}</p>
            <p class="mt-0.5 text-zinc-600 dark:text-zinc-400">{{ __('Your reviewers, cards, Trash and study history are deleted for good.') }}</p>
        </div>

        <flux:modal.trigger name="confirm-user-deletion">
            <flux:button variant="danger" icon="trash" class="shrink-0" data-test="delete-user-button">
                {{ __('Delete account') }}
            </flux:button>
        </flux:modal.trigger>
    </div>

    <livewire:pages::settings.delete-user-modal />
</x-settings-section>
