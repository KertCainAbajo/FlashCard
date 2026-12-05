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

<flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
    <form method="POST" wire:submit="deleteUser" class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Are you sure you want to delete your account?') }}</flux:heading>

            <flux:subheading>
                {{ __('Your reviewers, cards, Trash and study history will be permanently deleted. Type DELETE below to confirm.') }}
            </flux:subheading>
        </div>

        <flux:input wire:model="confirmation" :label="__('Type DELETE to confirm')" autocomplete="off" data-test="delete-confirmation" />

        <div class="flex justify-end space-x-2 rtl:space-x-reverse">
            <flux:modal.close>
                <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
            </flux:modal.close>

            <flux:button variant="danger" type="submit" data-test="confirm-delete-user-button">
                {{ __('Delete account') }}
            </flux:button>
        </div>
    </form>
</flux:modal>
