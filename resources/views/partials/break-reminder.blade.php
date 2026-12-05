{{--
    Study break reminder (20-20-20 rule). Hidden until resources/js/app.js shows it after the
    student has studied for the interval chosen in Settings → Appearance → Eye comfort.
    wire:ignore keeps Livewire from re-hiding it when the card changes.
--}}
<div wire:ignore>
    <div
        data-break-reminder
        hidden
        role="status"
        aria-live="polite"
        class="rounded-2xl border border-brand-500/20 bg-[#fff5f9] p-5 text-zinc-700 shadow-sm dark:border-brand-400/30 dark:bg-brand-700/15 dark:text-zinc-200"
    >
        <div data-break-step="ask" class="flex flex-col gap-4 sm:flex-row sm:items-center">
            <flux:icon.eye class="size-8 shrink-0 text-brand-500 dark:text-brand-300" />
            <div class="flex-1">
                <p class="font-semibold text-zinc-900 dark:text-white">{{ __('Time to rest your eyes') }}</p>
                <p class="mt-1 text-sm">{{ __('You have been studying for a while. Look at something about 6 metres (20 feet) away for 20 seconds, blink a few times and relax your shoulders.') }}</p>
            </div>
            <div class="flex shrink-0 gap-2">
                <flux:button size="sm" variant="primary" data-break-action="rest">{{ __('Rest my eyes') }}</flux:button>
                <flux:button size="sm" variant="ghost" data-break-action="later">{{ __('Later') }}</flux:button>
            </div>
        </div>

        <div data-break-step="rest" hidden class="flex flex-col items-center gap-2 py-2 text-center">
            <p class="text-sm">{{ __('Look far away and blink slowly…') }}</p>
            <p class="font-serif text-5xl text-brand-600 tabular-nums dark:text-brand-300" data-break-countdown>20</p>
            <flux:button size="sm" variant="ghost" data-break-action="done">{{ __('I\'m done') }}</flux:button>
        </div>
    </div>
</div>
