<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component {
    /** The user types DELETE to confirm (there is no password: sign-in is with Google). */
    public string $confirmation = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate(
            ['confirmation' => ['required', 'in:DELETE']],
            ['confirmation.required' => __('Type DELETE to confirm.'), 'confirmation.in' => __('Type DELETE to confirm.')],
        );

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable variant="bare" class="alert-dialog">
    <form method="POST" wire:submit="deleteUser">
        <x-alert-panel tone="danger" icon="user-minus" :title="__('Delete your account?')">
            {{ __('Your reviewers, cards, Trash and study history will be permanently deleted. This cannot be undone.') }}

            <div class="mt-5 text-start">
                <flux:input wire:model="confirmation" :label="__('Type DELETE to confirm')" placeholder="DELETE" autocomplete="off" data-test="delete-confirmation" />
            </div>

            <x-slot:actions>
                <flux:modal.close>
                    <flux:button variant="filled" class="w-full">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" type="submit" icon="trash" class="w-full sm:w-auto" data-test="confirm-delete-user-button">
                    {{ __('Delete account') }}
                </flux:button>
            </x-slot:actions>
        </x-alert-panel>
    </form>
</flux:modal>
