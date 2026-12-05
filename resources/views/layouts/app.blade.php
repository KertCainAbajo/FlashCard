<x-layouts::app.sidebar :title="$title ?? null">
    {{-- overflow-clip: a study card flying off-screen (tilted, so also lower) must not add scrollbars. The page itself still scrolls. --}}
    {{-- wire:transition.navigate: moving to another page animates this area (see "Page changes" in app.css) --}}
    <flux:main id="main-content" tabindex="-1" wire:transition.navigate="page" class="overflow-clip focus:outline-none">
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
