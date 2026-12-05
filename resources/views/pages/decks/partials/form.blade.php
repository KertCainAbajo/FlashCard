{{-- Shared deck form used by pages::decks.create and pages::decks.edit. --}}
<form wire:submit="save" class="mt-6 space-y-6">
    <flux:input
        wire:model="form.title"
        :label="__('Title')"
        type="text"
        required
        autofocus
        maxlength="100"
        :placeholder="__('e.g. Spanish vocabulary')"
    />

    <flux:textarea
        wire:model="form.description"
        :label="__('Description')"
        :badge="__('Optional')"
        rows="3"
        maxlength="500"
        :placeholder="__('What is this reviewer about?')"
    />

    <div class="flex items-center gap-2">
        <flux:button variant="primary" type="submit" data-test="save-deck-button">
            {{ $submitLabel }}
        </flux:button>
        <flux:button variant="ghost" :href="$cancelUrl ?? route('dashboard')" wire:navigate>
            {{ __('Cancel') }}
        </flux:button>
    </div>
</form>
