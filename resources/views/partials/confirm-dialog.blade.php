{{--
    One styled "Are you sure?" pop-up for the whole app, in place of the browser's plain confirm() box.

    Ask from any button inside a Livewire component:
        x-on:click="$dispatch('confirm-action', {
            title: 'Delete this card permanently?',
            message: 'This cannot be undone.',
            confirm: 'Delete permanently',  // the red button's label
            icon: 'trash',                  // trash | undo (optional)
            run: () => $wire.deleteCardForever(12),
        })"
--}}
<div
    x-data="{
        title: '',
        message: '',
        confirm: '',
        icon: 'trash',
        run: null,
        ask(detail) {
            this.title = detail.title ?? '';
            this.message = detail.message ?? '';
            this.confirm = detail.confirm ?? @js(__('Confirm'));
            this.icon = detail.icon ?? 'trash';
            this.run = detail.run ?? null;
            this.$refs.dialog.showModal();
        },
        yes() {
            const run = this.run;
            this.run = null;
            this.$refs.dialog.close();
            if (typeof run === 'function') run();
        },
    }"
    x-on:confirm-action.window="ask($event.detail)"
>
    <dialog
        x-ref="dialog"
        class="alert-dialog"
        aria-labelledby="confirm-dialog-title"
        data-test="confirm-dialog"
        x-on:click.self="$el.close()"
    >
        <x-alert-panel tone="danger" :closable="false">
            <x-slot:glyph>
                <flux:icon.trash class="size-7" x-show="icon === 'trash'" />
                <flux:icon.arrow-uturn-left class="size-7" x-show="icon === 'undo'" x-cloak />
            </x-slot:glyph>
            <x-slot:title><span id="confirm-dialog-title" x-text="title"></span></x-slot:title>

            <span x-text="message"></span>

            <x-slot:actions>
                <flux:button variant="filled" class="w-full sm:w-auto" x-on:click="$refs.dialog.close()" data-test="confirm-dialog-cancel" autofocus>{{ __('Cancel') }}</flux:button>
                <flux:button variant="danger" class="w-full sm:w-auto" x-on:click="yes()" data-test="confirm-dialog-confirm"><span x-text="confirm"></span></flux:button>
            </x-slot:actions>
        </x-alert-panel>
    </dialog>
</div>
