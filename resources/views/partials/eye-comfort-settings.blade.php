{{--
    Eye comfort settings, saved on this device (see "Eye comfort" in resources/js/app.js).
    Comfortable for long study sessions: less blue light, no motion, bigger text and regular breaks.
--}}
<div x-data="comfortSettings" class="mt-10 space-y-8" data-test="eye-comfort">
    <div>
        <flux:heading size="lg">{{ __('Eye comfort') }}</flux:heading>
        <flux:subheading>{{ __('Make long study sessions easier on your eyes. These settings are saved on this device.') }}</flux:subheading>
    </div>

    <flux:switch x-model="warm" data-test="comfort-warm" :label="__('Warm screen tint')" :description="__('Adds a soft amber tint that cuts blue light, which is easier on the eyes in the evening (like your phone\'s night mode).')" />

    <flux:switch x-model="calm" data-test="comfort-calm" :label="__('Calm mode')" :description="__('Turns off animations and click effects, so nothing moves while you focus.')" />

    <flux:field>
        <flux:label>{{ __('Text size') }}</flux:label>
        <flux:radio.group variant="segmented" x-model="text" data-test="comfort-text">
            <flux:radio value="normal">{{ __('Normal') }}</flux:radio>
            <flux:radio value="large">{{ __('Large') }}</flux:radio>
            <flux:radio value="larger">{{ __('Larger') }}</flux:radio>
        </flux:radio.group>
    </flux:field>

    <flux:switch x-model="breaks" data-test="comfort-breaks" :label="__('Break reminders')" :description="__('While you study, reminds you to rest your eyes: look at something about 6 metres (20 feet) away for 20 seconds.')" />

    <flux:field x-show="breaks">
        <flux:label>{{ __('Remind me every') }}</flux:label>
        <flux:radio.group variant="segmented" x-model="breakMinutes">
            <flux:radio value="20">{{ __('20 min') }}</flux:radio>
            <flux:radio value="25">{{ __('25 min') }}</flux:radio>
            <flux:radio value="30">{{ __('30 min') }}</flux:radio>
            <flux:radio value="45">{{ __('45 min') }}</flux:radio>
        </flux:radio.group>
    </flux:field>

    <flux:callout icon="light-bulb" variant="secondary">
        <flux:callout.text>
            {{ __('Tip: Dark mode at night, a screen brightness that matches the room, and sitting an arm\'s length from the screen also reduce eye strain and headaches.') }}
        </flux:callout.text>
    </flux:callout>
</div>
