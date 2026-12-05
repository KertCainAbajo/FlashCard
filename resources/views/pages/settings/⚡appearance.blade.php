<?php

use Livewire\Component;
use Livewire\Attributes\Title;

new #[Title('Appearance settings')] class extends Component {
    //
}; ?>

<section class="mx-auto w-full max-w-6xl">
    @include('partials.settings-heading')

    <x-pages::settings.layout>
        {{-- Theme: picture tiles for light, dark and "same as my device" --}}
        <x-settings-section icon="swatch" :title="__('Theme')" :description="__('Choose how ACADECARDS looks. System follows your device.')">
            <div x-data class="grid grid-cols-3 gap-3" role="radiogroup" aria-label="{{ __('Theme') }}" data-test="theme-picker">
                @foreach ([
                    ['value' => 'light', 'label' => __('Light'), 'icon' => 'sun'],
                    ['value' => 'dark', 'label' => __('Dark'), 'icon' => 'moon'],
                    ['value' => 'system', 'label' => __('System'), 'icon' => 'computer-desktop'],
                ] as $theme)
                    <label class="group/theme cursor-pointer">
                        <input type="radio" name="theme" value="{{ $theme['value'] }}" x-model="$flux.appearance" class="peer sr-only">
                        <span class="block overflow-hidden rounded-2xl border-2 border-zinc-200 transition peer-checked:border-brand-500 peer-checked:shadow-lg peer-checked:shadow-brand-500/15 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-500/25 group-hover/theme:border-zinc-300 dark:border-zinc-700 dark:group-hover/theme:border-zinc-600 dark:peer-checked:border-brand-400">
                            {{-- A tiny picture of the app in this theme --}}
                            <span aria-hidden="true" @class([
                                'flex h-20 gap-1.5 p-2 sm:h-24',
                                'bg-zinc-100' => $theme['value'] === 'light',
                                'bg-zinc-900' => $theme['value'] === 'dark',
                                'bg-linear-to-r from-zinc-100 from-50% to-zinc-900 to-50%' => $theme['value'] === 'system',
                            ])>
                                <span @class(['w-1/4 rounded-md', 'bg-white' => $theme['value'] !== 'dark', 'bg-zinc-800' => $theme['value'] === 'dark'])></span>
                                <span class="flex flex-1 flex-col gap-1.5">
                                    <span @class(['h-2 w-2/3 rounded-full', 'bg-zinc-300' => $theme['value'] === 'light', 'bg-zinc-600' => $theme['value'] === 'dark', 'bg-zinc-400' => $theme['value'] === 'system'])></span>
                                    <span @class(['flex-1 rounded-md', 'bg-white' => $theme['value'] === 'light', 'bg-zinc-800' => $theme['value'] === 'dark', 'bg-linear-to-r from-white from-50% to-zinc-800 to-50%' => $theme['value'] === 'system'])></span>
                                    <span class="h-2 w-1/3 rounded-full bg-brand-500"></span>
                                </span>
                            </span>
                        </span>
                        <span class="mt-2 flex items-center justify-center gap-1.5 text-sm font-medium text-zinc-600 peer-checked:text-brand-600 dark:text-zinc-300 dark:peer-checked:text-brand-300">
                            <flux:icon :name="$theme['icon']" variant="micro" />
                            {{ $theme['label'] }}
                        </span>
                    </label>
                @endforeach
            </div>
        </x-settings-section>

        @include('partials.eye-comfort-settings')
    </x-pages::settings.layout>
</section>
