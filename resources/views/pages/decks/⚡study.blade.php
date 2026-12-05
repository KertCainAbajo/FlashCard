<?php

use App\Enums\Rating;
use App\Models\Card;
use App\Models\Deck;
use App\Services\SpacedRepetition;
use App\Services\StudySession;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public Deck $deck;

    /**
     * Queue and counters for this session (see App\Services\StudySession).
     */
    #[Locked]
    public StudySession $session;

    public function mount(Deck $deck): void
    {
        $this->authorize('view', $deck);

        $this->deck = $deck;
        $this->session = StudySession::start($deck);
    }

    /**
     * The card being shown, or null when the session is over.
     * Cards deleted mid-session (e.g. in another tab) are skipped.
     */
    #[Computed]
    public function card(): ?Card
    {
        while (($id = $this->session->currentCardId()) !== null) {
            $card = $this->deck->cards()->find($id);

            if ($card !== null) {
                return $card;
            }

            $this->session->skipCurrent();
        }

        return null;
    }

    /**
     * Rate the current card. $cardId must be the card on screen; anything else
     * (a double-click, a stale tab) is ignored.
     */
    public function rate(int $cardId, int $rating): void
    {
        $this->authorize('update', $this->deck);

        $rating = Rating::tryFrom($rating);
        $card = $this->card;

        if ($rating === null || $card === null || $card->id !== $cardId) {
            return;
        }

        $this->session->rate($card, $rating, Auth::user(), app(SpacedRepetition::class));

        unset($this->card);
    }

    public function restart(): void
    {
        $this->authorize('view', $this->deck);

        $this->session = StudySession::start($this->deck);

        unset($this->card, $this->nextDueAt);
    }

    /**
     * When the next card in this deck becomes due (for the end-of-session summary).
     */
    #[Computed]
    public function nextDueAt(): ?CarbonImmutable
    {
        return $this->deck->nextDueAt();
    }

    /**
     * New cards that did not fit in this session (over the 20-per-session limit).
     */
    #[Computed]
    public function newCardsWaiting(): int
    {
        return $this->deck->cards()->new()->count();
    }

    public function render()
    {
        return $this->view()->title(__('Study: :title', ['title' => $this->deck->title]));
    }
}; ?>

@php
    $card = $this->card;
    $done = $session->reviewsCount();
    $total = $done + $session->remainingCount();
@endphp

<div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
    @include('partials.break-reminder')

    <div class="flex items-center justify-between gap-4">
        <flux:button variant="ghost" size="sm" icon="arrow-left" :href="route('decks.show', $deck)" wire:navigate>
            <span class="max-w-48 truncate sm:max-w-xs">{{ $deck->title }}</span>
        </flux:button>

        @if ($card)
            <div class="flex items-center gap-2">
                <flux:badge color="green" icon="check" class="tabular-nums" data-test="correct-count" :title="__('Right answers')">
                    {{ $session->correctCount() }}
                </flux:badge>
                <flux:badge color="red" icon="x-mark" class="tabular-nums" data-test="wrong-count" :title="__('Wrong answers')">
                    {{ $session->wrongCount() }}
                </flux:badge>
                <flux:text class="ms-1 tabular-nums" data-test="study-progress">
                    {{ $done + 1 }} / {{ $total }}
                </flux:text>
            </div>
        @endif
    </div>

    @if ($card === null && $session->hadNothingToStudy())
        {{-- Nothing due right now --}}
        <div class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-zinc-300 px-6 py-16 text-center dark:border-zinc-600">
            @if ($deck->cards()->exists())
                <flux:icon.check-circle class="size-12 text-green-500" />
                <flux:heading size="lg">{{ __('All caught up!') }}</flux:heading>
                <flux:text>
                    @if ($this->nextDueAt)
                        {{ __('No cards are due. The next one is due :when.', ['when' => $this->nextDueAt->diffForHumans()]) }}
                    @else
                        {{ __('No cards are due right now.') }}
                    @endif
                </flux:text>
                <flux:button variant="primary" :href="route('dashboard')" wire:navigate class="mt-2">{{ __('Back to My Reviewers') }}</flux:button>
            @else
                <flux:icon.rectangle-stack class="size-10 text-zinc-400" />
                <flux:heading size="lg">{{ __('Nothing to study yet') }}</flux:heading>
                <flux:text>{{ __('This reviewer has no cards. Add a few and come back!') }}</flux:text>
                <flux:button variant="primary" icon="plus" :href="route('decks.show', $deck)" wire:navigate class="mt-2">
                    {{ __('Add cards') }}
                </flux:button>
            @endif
        </div>
    @elseif ($card === null)
        {{-- End-of-session summary --}}
        <div class="flex flex-col items-center gap-4 rounded-xl border border-zinc-200 px-6 py-12 text-center dark:border-zinc-700" data-test="session-summary">
            <flux:icon.check-circle class="size-12 text-green-500" />
            <flux:heading size="lg">{{ __('Session complete!') }}</flux:heading>
            <flux:text>
                {{ trans_choice('You reviewed :count card.|You reviewed :count cards.', $session->reviewedCount()) }}
            </flux:text>

            <dl class="grid w-full max-w-xs grid-cols-2 gap-3">
                <div class="rounded-xl border border-green-200 bg-green-50 p-4 dark:border-green-900 dark:bg-green-950/40">
                    <dt class="flex items-center justify-center gap-1 text-sm text-green-700 dark:text-green-400">
                        <flux:icon.check variant="micro" /> {{ __('Right') }}
                    </dt>
                    <dd class="text-3xl font-semibold tabular-nums text-green-800 dark:text-green-300" data-test="summary-correct">{{ $session->correctCount() }}</dd>
                </div>
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900 dark:bg-red-950/40">
                    <dt class="flex items-center justify-center gap-1 text-sm text-red-700 dark:text-red-400">
                        <flux:icon.x-mark variant="micro" /> {{ __('Wrong') }}
                    </dt>
                    <dd class="text-3xl font-semibold tabular-nums text-red-800 dark:text-red-300" data-test="summary-wrong">{{ $session->wrongCount() }}</dd>
                </div>
            </dl>

            <flux:text>
                @if ($this->nextDueAt)
                    {{ __('Next card due: :date (:when).', ['date' => $this->nextDueAt->toFormattedDayDateString(), 'when' => $this->nextDueAt->diffForHumans()]) }}
                @endif
                @if ($this->newCardsWaiting > 0)
                    {{ trans_choice(':count new card is waiting.|:count new cards are waiting.', $this->newCardsWaiting) }}
                @endif
            </flux:text>

            <div class="mt-2 flex flex-wrap justify-center gap-2">
                @if ($this->newCardsWaiting > 0)
                    <flux:button icon="arrow-path" wire:click="restart">{{ __('Study more') }}</flux:button>
                @endif
                <flux:button variant="primary" :href="route('dashboard')" wire:navigate>{{ __('Back to My Reviewers') }}</flux:button>
            </div>
        </div>
    @else
        {{-- Progress bar --}}
        <div class="h-1.5 w-full overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700" aria-hidden="true">
            <div class="h-full rounded-full bg-accent transition-all duration-300" style="width: {{ $total > 0 ? ($done / $total) * 100 : 0 }}%"></div>
        </div>

        {{--
            Keyed per showing (a missed card can come back) so the Alpine state resets every time.

            Tap / Space flips the card. Once flipped, swipe (or drag with the mouse):
              ← left  = I got it right  → rated "Good"  (scheduled further out)
              → right = I got it wrong  → rated "Again" (comes back this session)
            Arrow keys and the two buttons do the same without a gesture.
        --}}
        <div
            wire:key="study-card-{{ $card->id }}-{{ $done }}"
            x-data="{
                flipped: false,
                busy: false,
                dx: 0,
                dragging: false,
                moved: false,
                startX: 0,
                startY: 0,
                pointerId: null,
                reduceMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
                threshold() {
                    return Math.min(120, this.$refs.swipe.offsetWidth * 0.25)
                },
                isTyping(event) {
                    return event.target.closest('input, textarea, select, [contenteditable]') !== null
                },
                down(event) {
                    if (this.busy || (event.pointerType === 'mouse' && event.button !== 0)) return
                    this.dragging = true
                    this.moved = false
                    this.startX = event.clientX
                    this.startY = event.clientY
                    this.pointerId = event.pointerId
                },
                move(event) {
                    if (! this.dragging || event.pointerId !== this.pointerId) return
                    const x = event.clientX - this.startX
                    const y = event.clientY - this.startY

                    if (! this.moved) {
                        if (Math.abs(x) < 8) return
                        // Mostly vertical: let the page scroll instead.
                        if (Math.abs(y) > Math.abs(x)) { this.dragging = false; return }
                        this.moved = true
                        this.$refs.swipe.setPointerCapture(event.pointerId)
                    }

                    // Before the answer is shown the card only wiggles a little.
                    this.dx = this.flipped ? x : x * 0.15
                },
                up(event) {
                    if (! this.dragging || event.pointerId !== this.pointerId) return
                    this.dragging = false

                    if (! this.moved) {
                        this.flipped = ! this.flipped // a tap
                    } else if (this.flipped && Math.abs(this.dx) > this.threshold()) {
                        this.answer(this.dx < 0)
                    } else {
                        this.dx = 0 // not far enough: snap back
                    }
                },
                cancel() {
                    this.dragging = false
                    if (! this.busy) this.dx = 0
                },
                answer(correct) {
                    if (! this.flipped || this.busy) return
                    this.busy = true
                    this.dx = (correct ? -1 : 1) * (window.innerWidth + this.$refs.swipe.offsetWidth)

                    setTimeout(() => {
                        $wire.rate({{ $card->id }}, correct ? {{ Rating::Good->value }} : {{ Rating::Again->value }})
                            .catch(() => { this.busy = false; this.dx = 0 })
                    }, this.reduceMotion ? 0 : 250)
                },
                onKeydown(event) {
                    if (this.isTyping(event) || event.repeat || event.ctrlKey || event.metaKey || event.altKey) return

                    if (event.code === 'Space') {
                        event.preventDefault()
                        this.flipped = ! this.flipped
                    } else if (event.key === 'ArrowLeft' && this.flipped) {
                        event.preventDefault()
                        this.answer(true)
                    } else if (event.key === 'ArrowRight' && this.flipped) {
                        event.preventDefault()
                        this.answer(false)
                    }
                },
            }"
            x-on:keydown.window="onKeydown($event)"
            {{-- Stop Space from also "clicking" a focused button when it is released. --}}
            x-on:keyup.window="if ($event.code === 'Space' && ! isTyping($event)) $event.preventDefault()"
            class="flex flex-col gap-6"
        >
            {{-- The swipe layer: moves and tilts with the finger, separate from the 3D flip inside it. --}}
            <div
                x-ref="swipe"
                x-on:pointerdown="down($event)"
                x-on:pointermove="move($event)"
                x-on:pointerup="up($event)"
                x-on:pointercancel="cancel()"
                x-on:keydown.enter.prevent="flipped = ! flipped"
                x-bind:style="`transform: translateX(${dx}px) rotate(${dx / 25}deg)`"
                x-bind:class="dragging && moved ? '' : 'transition-transform duration-300 ease-out motion-reduce:transition-none'"
                class="relative touch-pan-y select-none perspective-distant"
                role="button"
                tabindex="0"
                x-bind:aria-pressed="flipped"
                aria-label="{{ __('Flashcard. Tap or press Space to flip. Then swipe left or press the left arrow if you got it right, swipe right or press the right arrow if you got it wrong.') }}"
                data-test="study-card"
            >
                {{-- "Right" / "Wrong" stamps that fade in as the card is dragged --}}
                <div
                    class="pointer-events-none absolute start-4 top-4 z-10 -rotate-12 rounded-lg border-4 border-green-500 px-3 py-1 text-xl font-bold uppercase tracking-wider text-green-500"
                    x-bind:style="`opacity: ${flipped && dx < 0 ? Math.min(1, -dx / threshold()) : 0}`"
                    style="opacity: 0"
                    aria-hidden="true"
                >{{ __('Right') }}</div>
                <div
                    class="pointer-events-none absolute end-4 top-4 z-10 rotate-12 rounded-lg border-4 border-red-500 px-3 py-1 text-xl font-bold uppercase tracking-wider text-red-500"
                    x-bind:style="`opacity: ${flipped && dx > 0 ? Math.min(1, dx / threshold()) : 0}`"
                    style="opacity: 0"
                    aria-hidden="true"
                >{{ __('Wrong') }}</div>

                <div
                    class="relative grid min-h-64 cursor-grab transition-transform duration-500 ease-out transform-3d active:cursor-grabbing motion-reduce:transition-none sm:min-h-80"
                    x-bind:class="flipped && 'rotate-y-180'"
                >
                    {{-- Front --}}
                    <div
                        class="col-start-1 row-start-1 flex flex-col items-center justify-center gap-4 rounded-2xl border border-zinc-200 bg-white p-6 text-center shadow-sm backface-hidden sm:p-10 dark:border-zinc-700 dark:bg-zinc-900"
                        x-bind:aria-hidden="flipped"
                    >
                        <flux:text size="sm" class="text-xs uppercase tracking-wide">
                            {{ $card->isNew() ? __('New card') : __('Front') }}
                        </flux:text>
                        <p class="whitespace-pre-line break-words text-xl font-medium text-zinc-900 sm:text-2xl dark:text-white">{{ $card->front }}</p>
                    </div>

                    {{-- Back (pre-rotated so it faces the user once the card turns over) --}}
                    <div
                        class="col-start-1 row-start-1 flex rotate-y-180 flex-col items-center justify-center gap-4 rounded-2xl border border-zinc-200 bg-zinc-50 p-6 text-center shadow-sm backface-hidden sm:p-10 dark:border-zinc-700 dark:bg-zinc-800"
                        x-bind:aria-hidden="! flipped"
                    >
                        <flux:text size="sm" class="text-xs uppercase tracking-wide">{{ __('Back') }}</flux:text>
                        <p class="whitespace-pre-line break-words text-xl font-medium text-zinc-900 sm:text-2xl dark:text-white">{{ $card->back }}</p>
                    </div>
                </div>
            </div>

            {{-- Before flipping --}}
            <flux:text x-show="! flipped" size="sm" class="text-center">
                {{ __('Tap the card to see the answer.') }}
                <span class="hidden sm:inline">
                    (<kbd class="rounded border border-zinc-300 px-1.5 py-0.5 font-mono text-xs dark:border-zinc-600">Space</kbd>)
                </span>
            </flux:text>

            {{-- After flipping: swipe hint only (answering is by swipe; ← / → keys also work on desktop) --}}
            <div x-show="flipped" x-cloak class="flex items-center justify-center gap-3 text-sm">
                <span class="flex items-center gap-1 font-medium text-green-600 dark:text-green-400">
                    <flux:icon.arrow-left variant="mini" /> {{ __('Right') }}
                </span>
                <flux:text size="sm">{{ __('Swipe the card') }}</flux:text>
                <span class="flex items-center gap-1 font-medium text-red-600 dark:text-red-400">
                    {{ __('Wrong') }} <flux:icon.arrow-right variant="mini" />
                </span>
            </div>
        </div>
    @endif
</div>
