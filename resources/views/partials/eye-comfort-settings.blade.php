{{--
    Eye comfort settings, saved on this device (see "Eye comfort" in resources/js/app.js).
    Comfortable for long study sessions: less blue light, no motion, bigger text and regular breaks.
--}}
<div x-data="comfortSettings" data-test="eye-comfort">
    <x-settings-section icon="eye" :title="__('Eye comfort')" :description="__('Make long study sessions easier on your eyes. These settings are saved on this device.')">
        <div class="divide-y divide-zinc-100 rounded-2xl border border-zinc-100 dark:divide-zinc-800 dark:border-zinc-800">
            <div class="p-4">
                <flux:switch x-model="warm" data-test="comfort-warm" :label="__('Warm screen tint')" :description="__('Adds a soft amber tint that cuts blue light, which is easier on the eyes in the evening (like your phone\'s night mode).')" />
            </div>

            <div class="p-4">
                <flux:switch x-model="calm" data-test="comfort-calm" :label="__('Calm mode')" :description="__('Turns off animations and click effects, so nothing moves while you focus.')" />
            </div>

            <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-medium text-zinc-800 dark:text-white">{{ __('Text size') }}</p>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Bigger text is easier to read from a distance.') }}</p>
                </div>
                <flux:radio.group variant="segmented" x-model="text" data-test="comfort-text" :aria-label="__('Text size')">
                    <flux:radio value="normal">{{ __('Normal') }}</flux:radio>
                    <flux:radio value="large">{{ __('Large') }}</flux:radio>
                    <flux:radio value="larger">{{ __('Larger') }}</flux:radio>
                </flux:radio.group>
            </div>

            <div class="space-y-4 p-4">
                <flux:switch x-model="breaks" data-test="comfort-breaks" :label="__('Break reminders')" :description="__('While you study, reminds you to rest your eyes: look at something about 6 metres (20 feet) away for 20 seconds.')" />

                <div x-show="breaks" x-transition.opacity class="flex flex-col gap-3 rounded-xl bg-zinc-50 p-3 sm:flex-row sm:items-center sm:justify-between dark:bg-zinc-800/50">
                    <p class="flex items-center gap-2 text-sm font-medium text-zinc-700 dark:text-zinc-200">
                        <flux:icon.clock variant="mini" class="text-brand-500 dark:text-brand-300" /> {{ __('Remind me every') }}
                    </p>
                    <flux:radio.group variant="segmented" size="sm" x-model="breakMinutes" :aria-label="__('Remind me every')">
                        <flux:radio value="20">{{ __('20 min') }}</flux:radio>
                        <flux:radio value="25">{{ __('25 min') }}</flux:radio>
                        <flux:radio value="30">{{ __('30 min') }}</flux:radio>
                        <flux:radio value="45">{{ __('45 min') }}</flux:radio>
                    </flux:radio.group>
                </div>
            </div>
        </div>

        <x-notice tone="brand" icon="light-bulb" :title="__('Tip')" class="mt-5">
            {{ __("Dark mode at night, a screen brightness that matches the room, and sitting an arm's length from the screen also reduce eye strain and headaches.") }}
        </x-notice>
    </x-settings-section>
</div>
