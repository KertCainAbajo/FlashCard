<x-layouts::app.sidebar :title="$title ?? null">
    {{-- overflow-clip: a study card flying off-screen (tilted, so also lower) must not add scrollbars. The page itself still scrolls. --}}
    <flux:main id="main-content" tabindex="-1" class="overflow-clip focus:outline-none">
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
