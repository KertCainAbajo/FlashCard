<?php

use App\Support\Inspiration;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Inspiration')] class extends Component {
    /**
     * Every verse and quote, with a stable id (likes are saved by id on the device).
     * The feed shuffles them in the browser and keeps going without end (see "Inspiration feed" in resources/js/app.js).
     *
     * @return list<array{id: string, kind: string, text: string, source: string}>
     */
    public function items(): array
    {
        $tag = fn (string $kind, array $list) => array_map(
            fn (array $item, int $i) => ['id' => $kind.'-'.$i, 'kind' => $kind, ...$item],
            $list,
            array_keys($list),
        );

        return [...$tag('verse', Inspiration::verses()), ...$tag('quote', Inspiration::quotes())];
    }

    /**
     * Today's verse and quote: the first two reels of "For you".
     *
     * @return list<string>
     */
    public function todayIds(): array
    {
        return [
            'verse-'.Inspiration::indexFor(Inspiration::verses(), now()),
            'quote-'.Inspiration::indexFor(Inspiration::quotes(), now()),
        ];
    }
}; ?>

@php
    // One look per item, picked by its place in the list (written out in full so Tailwind keeps the classes).
    $looks = [
        'from-brand-400 via-brand-600 to-brand-900',
        'from-brand-500 via-brand-700 to-zinc-950',
        'from-red-700 via-brand-700 to-brand-900',
        'from-brand-300 via-brand-500 to-brand-800',
        'from-brand-600 via-brand-800 to-black',
        'from-red-800 via-brand-600 to-zinc-900',
        'from-brand-400 via-brand-700 to-stone-900',
        'from-brand-500 via-red-900 to-brand-900',
    ];
    $messages = ['copied' => __('Copied. Paste it anywhere to share.'), 'failed' => __('Could not share this one. Try again.')];
@endphp

<div
    x-data="reelFeed(@js($this->items()), @js($this->todayIds()))"
    class="reels relative -m-6 h-[calc(100dvh-3.5rem)] overflow-hidden bg-zinc-950 select-none lg:-m-8 lg:h-dvh"
    data-test="inspiration-page"
>
    {{-- Ambient glow: the current reel's colours, blurred behind everything, crossfading as you scroll --}}
    <template x-for="reel in near" :key="'glow-' + reel.n">
        <div
            aria-hidden="true"
            class="reel-ambient pointer-events-none absolute inset-0 scale-125 bg-linear-to-br blur-3xl"
            x-bind:class="@js($looks)[items.indexOf(reel.item) % {{ count($looks) }}]"
            x-bind:style="'opacity: ' + (reel.n === pos ? 0.55 : 0)"
        ></div>
    </template>
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_center,transparent_30%,rgba(9,9,11,0.75))]"></div>

    {{-- The phone-shaped stage --}}
    <div class="relative mx-auto flex h-full w-full max-w-[30rem] items-center sm:py-5">
        <div
            class="relative h-full w-full overflow-hidden bg-zinc-900 shadow-2xl shadow-black/50 sm:rounded-[2rem] sm:ring-1 sm:ring-white/10"
            data-no-click-effect
            data-no-ripple
        >
            {{-- The feed: the browser's own scrolling, snapping to one reel at a time (like Instagram) --}}
            <div
                x-ref="feed"
                x-on:scroll.passive="onScroll()"
                x-on:wheel="wheel($event)"
                class="reel-feed absolute inset-0 snap-y snap-mandatory overflow-y-scroll overscroll-contain"
                role="region"
                aria-label="{{ __('Verses and quotes') }}"
                tabindex="-1"
                data-test="reel-feed"
            >
                <template x-for="reel in reels" :key="tab + '-' + reel.n">
                    <article
                        x-on:pointerup="$event.pointerType !== 'mouse' && tap(reel)"
                        x-on:dblclick="tap(reel); tap(reel)"
                        class="reel relative h-full snap-start snap-always overflow-hidden"
                        x-bind:aria-hidden="reel.n !== pos"
                        data-test="reel"
                    >
                        <div class="absolute inset-0 bg-linear-to-br" x-bind:class="@js($looks)[items.indexOf(reel.item) % {{ count($looks) }}]"></div>
                        <span aria-hidden="true" class="reel-orb pointer-events-none absolute -top-24 -left-24 size-80 rounded-full bg-white/15 blur-3xl"></span>
                        <span aria-hidden="true" class="reel-orb reel-orb-2 pointer-events-none absolute -right-20 bottom-0 size-72 rounded-full bg-black/25 blur-3xl"></span>
                        <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-linear-to-b from-black/25 via-transparent to-black/40"></div>

                        {{-- The words drift a little slower than the reel while scrolling (parallax, see app.css) --}}
                        <div class="reel-text relative flex h-full flex-col justify-center px-7 pt-24 pb-28 text-white sm:px-9">
                            <span aria-hidden="true" class="pointer-events-none mb-2 font-serif text-8xl leading-[0.6] text-white/30">&ldquo;</span>

                            <p class="mb-5 inline-flex items-center gap-1.5 self-start rounded-full bg-white/20 px-3 py-1 text-[11px] font-semibold tracking-[0.14em] uppercase ring-1 ring-white/25">
                                <span x-text="reel.n < 2 && tab === 'all' && firstIds.includes(reel.item.id)
                                    ? (reel.item.kind === 'verse' ? @js(__('Verse of the day')) : @js(__('Quote of the day')))
                                    : (reel.item.kind === 'verse' ? @js(__('Bible verse')) : (reel.item.source === 'Study tip' ? @js(__('Study tip')) : @js(__('Quote'))))"></span>
                            </p>

                            <blockquote
                                class="pe-10 font-serif leading-[1.22] font-medium text-balance drop-shadow-[0_2px_12px_rgba(0,0,0,0.25)]"
                                x-bind:class="reel.item.text.length > 150 ? 'text-[1.6rem]' : (reel.item.text.length > 80 ? 'text-[2rem]' : 'text-[2.5rem]')"
                                x-text="reel.item.text"
                            ></blockquote>

                            <p class="mt-7 flex items-center gap-3 pe-10 text-base font-semibold text-white/90">
                                <span aria-hidden="true" class="h-px w-8 bg-white/60"></span>
                                <span x-text="reel.item.source"></span>
                                <span x-show="reel.item.kind === 'verse'" class="text-xs font-medium text-white/60">KJV</span>
                            </p>
                        </div>

                        {{-- Big heart after a double-tap --}}
                        <template x-if="burst === reel.n">
                            <span aria-hidden="true" class="pointer-events-none absolute inset-0 flex items-center justify-center">
                                <flux:icon.heart variant="solid" class="reel-heart size-32 text-white drop-shadow-[0_8px_30px_rgba(0,0,0,0.35)]" />
                            </span>
                        </template>
                    </article>
                </template>
            </div>

            {{-- Liked tab with nothing liked yet --}}
            <div x-show="empty" x-cloak class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-linear-to-b from-zinc-800 to-zinc-950 px-8 text-center text-white" data-test="reels-empty">
                <span class="flex size-16 items-center justify-center rounded-full bg-white/10 ring-1 ring-white/15">
                    <flux:icon.heart class="size-8" />
                </span>
                <p class="font-serif text-2xl">{{ __('Nothing liked yet') }}</p>
                <p class="max-w-xs text-sm text-white/70">{{ __('Tap the heart, or double-tap a verse or quote, to keep it here.') }}</p>
                <button type="button" x-on:click="show('all')" class="mt-2 rounded-full bg-white px-4 py-2 text-sm font-semibold text-zinc-900 transition hover:scale-105">{{ __('Browse all') }}</button>
            </div>

            {{-- Top: auto-play progress, tabs --}}
            <div class="pointer-events-none absolute inset-x-0 top-0 z-20 bg-linear-to-b from-black/35 to-transparent p-3 pb-10">
                <div class="mb-2.5 h-0.5 overflow-hidden rounded-full bg-white/20" x-show="autoplay && ! empty" x-cloak>
                    <template x-for="n in [pos]" :key="'progress-' + n">
                        <div class="reel-progress h-full origin-left rounded-full bg-white" style="animation-duration: 9000ms"></div>
                    </template>
                </div>
                <div class="pointer-events-auto flex items-center justify-center">
                    <div class="flex gap-0.5 rounded-full bg-black/35 p-1 text-xs font-semibold whitespace-nowrap ring-1 ring-white/10 sm:text-sm" role="tablist" aria-label="{{ __('Show') }}" data-test="inspiration-tabs">
                        @foreach (['all' => __('For you'), 'verse' => __('Verses'), 'quote' => __('Quotes'), 'liked' => __('Liked')] as $value => $label)
                            <button
                                type="button"
                                role="tab"
                                x-on:click="show(@js($value))"
                                x-bind:aria-selected="tab === @js($value)"
                                x-bind:class="tab === @js($value) ? 'bg-white text-zinc-900 shadow-md' : 'text-white/75 hover:text-white'"
                                class="rounded-full px-3 py-1.5 transition-all duration-300 sm:px-3.5"
                            >{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Right side: like, share, auto-play --}}
            <div x-show="! empty" class="absolute end-3 bottom-10 z-20 flex flex-col items-center gap-4 text-[11px] font-semibold text-white">
                <button type="button" x-on:click="toggleLike(current.id)" x-bind:aria-pressed="current && isLiked(current.id)" aria-label="{{ __('Like') }}" class="group flex flex-col items-center gap-1" data-test="reel-like">
                    <span class="flex size-12 items-center justify-center rounded-full bg-black/30 ring-1 ring-white/15 transition duration-300 group-hover:scale-110 group-active:scale-90" x-bind:class="current && isLiked(current.id) ? 'text-red-400' : ''">
                        <flux:icon.heart variant="solid" x-show="current && isLiked(current.id)" class="reel-pop size-6" />
                        <flux:icon.heart x-show="! (current && isLiked(current.id))" class="size-6" />
                    </span>
                    <span x-text="current && isLiked(current.id) ? @js(__('Liked')) : @js(__('Like'))"></span>
                </button>
                <button type="button" x-on:click="share(current, @js($messages))" aria-label="{{ __('Share') }}" class="group flex flex-col items-center gap-1" data-test="reel-share">
                    <span class="flex size-12 items-center justify-center rounded-full bg-black/30 ring-1 ring-white/15 transition duration-300 group-hover:scale-110 group-active:scale-90">
                        <flux:icon.paper-airplane class="size-6 -rotate-12" />
                    </span>
                    {{ __('Share') }}
                </button>
                <button type="button" x-on:click="toggleAutoplay()" x-bind:aria-pressed="autoplay" aria-label="{{ __('Auto-play') }}" class="group flex flex-col items-center gap-1" data-test="reel-autoplay">
                    <span class="flex size-12 items-center justify-center rounded-full ring-1 ring-white/15 transition duration-300 group-hover:scale-110 group-active:scale-90" x-bind:class="autoplay ? 'bg-white text-zinc-900' : 'bg-black/30'">
                        <flux:icon.pause variant="solid" x-show="autoplay" class="size-5" />
                        <flux:icon.play variant="solid" x-show="! autoplay" class="size-5" />
                    </span>
                    <span x-text="autoplay ? @js(__('Playing')) : @js(__('Auto'))"></span>
                </button>
            </div>

            {{-- Swipe hint, on the first reel only --}}
            <p x-show="pos === 0 && ! empty" x-transition.opacity.duration.500ms class="pointer-events-none absolute inset-x-0 bottom-4 z-10 flex items-center justify-center gap-1.5 text-xs font-medium text-white/75">
                <flux:icon.chevron-double-up variant="micro" class="motion-safe:animate-bounce" />
                {{ __('Swipe up') }}
            </p>
        </div>
    </div>

    {{-- Wide screens: up / down buttons and keyboard help --}}
    <div class="absolute end-8 top-1/2 z-20 hidden -translate-y-1/2 flex-col gap-3 lg:flex">
        <button type="button" x-on:click="go(-1)" x-bind:disabled="pos === 0 || empty" aria-label="{{ __('Previous') }}" class="flex size-12 items-center justify-center rounded-full bg-white/10 text-white ring-1 ring-white/15 backdrop-blur-xl transition duration-300 hover:scale-110 hover:bg-white/20 disabled:pointer-events-none disabled:opacity-30" data-test="reel-prev">
            <flux:icon.chevron-up />
        </button>
        <button type="button" x-on:click="go(1)" x-bind:disabled="empty" aria-label="{{ __('Next') }}" class="flex size-12 items-center justify-center rounded-full bg-white/10 text-white ring-1 ring-white/15 backdrop-blur-xl transition duration-300 hover:scale-110 hover:bg-white/20 disabled:pointer-events-none disabled:opacity-30" data-test="reel-next">
            <flux:icon.chevron-down />
        </button>
    </div>
    <p class="absolute start-8 bottom-6 z-20 hidden text-xs text-white/45 lg:block">
        <kbd class="rounded bg-white/10 px-1.5 py-0.5 font-sans">↑</kbd> <kbd class="rounded bg-white/10 px-1.5 py-0.5 font-sans">↓</kbd> {{ __('to move') }}
        &middot; <kbd class="rounded bg-white/10 px-1.5 py-0.5 font-sans">L</kbd> {{ __('to like') }}
        &middot; {{ __('double-click to like') }}
    </p>
</div>
