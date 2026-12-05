<?php

use App\Enums\Rating;
use App\Models\Card;
use App\Models\Deck;
use App\Services\SpacedRepetition;
use App\Services\StudyProgress;
use App\Services\StudySession;
use App\Support\ActionLimit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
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

    /**
     * True when this visit picked up an unfinished session (see App\Services\StudyProgress).
     */
    #[Locked]
    public bool $resumed = false;

    public function mount(Deck $deck): void
    {
        $this->authorize('view', $deck);

        $this->deck = $deck;

        $saved = StudyProgress::get($deck->id);
        $this->resumed = $saved !== null && $saved->reviewsCount() > 0;
        $this->session = $saved ?? StudySession::start($deck);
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

        if ($rating === null || $card === null || $card->id !== $cardId || ! ActionLimit::attempt('rate')) {
            return;
        }

        $this->session->rate($card, $rating, Auth::user(), app(SpacedRepetition::class));
        StudyProgress::save($this->session); // so the user can leave and resume later
        $this->resumed = false;

        unset($this->card);
    }

    public function restart(): void
    {
        $this->authorize('view', $this->deck);

        $this->startFresh(StudySession::start($this->deck));
    }

    /**
     * "Retake": go through every card again as practice (the review schedule is not changed).
     */
    public function retake(): void
    {
        $this->authorize('view', $this->deck);

        $this->startFresh(StudySession::practice($this->deck));
    }

    /**
     * "Retake missed cards": practice only the cards answered wrong in the session that just ended.
     */
    public function retakeMissed(): void
    {
        $this->authorize('view', $this->deck);

        $missed = array_keys($this->session->misses());

        if ($missed !== []) {
            $this->startFresh(StudySession::practice($this->deck, $missed));
        }
    }

    /**
     * Leave the study page from the "Leave this session?" dialog.
     * $keep: true = "Resume later" (keep the place), false = "End session" (start fresh next time).
     */
    public function leave(string $to, bool $keep): void
    {
        $keep ? StudyProgress::save($this->session) : StudyProgress::forget($this->deck->id);

        // Only go to a page of this site; anything else goes back to the reviewer.
        $home = rtrim(url('/'), '/');
        $target = $to === $home || Str::startsWith($to, $home.'/') ? $to : route('decks.show', $this->deck);

        $this->redirect($target, navigate: true);
    }

    private function startFresh(StudySession $session): void
    {
        StudyProgress::forget($this->deck->id);

        $this->session = $session;
        $this->resumed = false;

        unset($this->card, $this->nextDueAt, $this->newCardsWaiting, $this->results);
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
     * The cards answered this session for the results list: missed ones first (most missed
     * first), then the ones answered right first time, each in the order they came up.
     *
     * @return array{missed: list<array{card: Card, misses: int}>, right: list<Card>}
     */
    #[Computed]
    public function results(): array
    {
        $ids = $this->session->reviewedCardIds();
        $misses = $this->session->misses();
        $cards = $this->deck->cards()->whereIn('id', $ids)->get()->keyBy('id');

        $missed = [];
        $right = [];

        foreach ($ids as $id) {
            $card = $cards->get($id);

            if ($card === null) {
                continue; // deleted since
            }

            if (isset($misses[$id])) {
                $missed[] = ['card' => $card, 'misses' => $misses[$id]];
            } else {
                $right[] = $card;
            }
        }

        usort($missed, fn (array $a, array $b): int => $b['misses'] <=> $a['misses']);

        return ['missed' => $missed, 'right' => $right];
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
    $done = $session->reviewsCount(); // answers given, counting repeats
    $total = $session->totalCards(); // distinct cards: does not grow when a missed card comes back
    $seen = $session->reviewedCount(); // distinct cards answered at least once
    $finished = $total - $session->cardsLeft(); // distinct cards out of the queue (answered right)
@endphp

{{--
    Leaving mid-session (back button, sidebar, any in-app link) asks first: keep studying,
    resume later (keeps your place) or end the session. Progress is saved after every answer,
    so closing the tab or the browser's Back button also lets you resume later.
--}}
<div
    class="mx-auto flex w-full max-w-5xl flex-col gap-6 pb-10"
    data-in-progress="{{ $card !== null && $done > 0 ? 'true' : 'false' }}"
    x-data="{ leaving: false, to: null }"
    x-on:livewire:navigate.document="if ($el.dataset.inProgress === 'true' && ! leaving && ! $event.detail?.history) { $event.preventDefault(); to = String($event.detail.url); $flux.modal('leave-session').show() }"
>
    @include('partials.break-reminder')

    {{-- Top bar: back to the reviewer, right / wrong counters, position in the session --}}
    <div class="flex items-center justify-between gap-4">
        <a href="{{ route('decks.show', $deck) }}" wire:navigate class="group inline-flex min-w-0 items-center gap-2 rounded-full border border-zinc-200 bg-white py-1.5 ps-2 pe-4 text-sm font-medium text-zinc-700 shadow-xs transition hover:border-brand-500/40 hover:text-brand-600 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:text-brand-300">
            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-zinc-100 transition group-hover:-translate-x-0.5 group-hover:bg-brand-500/10 dark:bg-zinc-800">
                <flux:icon.arrow-left variant="micro" />
            </span>
            <span class="max-w-40 truncate sm:max-w-xs">{{ $deck->title }}</span>
        </a>

        @if ($card)
            <div class="flex items-center gap-2 text-sm font-semibold">
                <span class="inline-flex items-center gap-1 rounded-full bg-green-100 px-3 py-1.5 text-green-700 tabular-nums dark:bg-green-500/15 dark:text-green-300" data-test="correct-count" title="{{ __('Right answers') }}">
                    <flux:icon.check variant="micro" /> {{ $session->correctCount() }}
                </span>
                <span class="inline-flex items-center gap-1 rounded-full bg-red-100 px-3 py-1.5 text-red-600 tabular-nums dark:bg-red-500/15 dark:text-red-300" data-test="wrong-count" title="{{ __('Wrong answers') }}">
                    <flux:icon.x-mark variant="micro" /> {{ $session->wrongCount() }}
                </span>
            </div>
        @endif
    </div>

    @if ($resumed && $card)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-brand-500/20 bg-brand-500/5 px-4 py-3 text-sm text-zinc-700 dark:text-zinc-200" data-test="resumed-note">
            <span class="flex items-center gap-2">
                <flux:icon.play-circle variant="mini" class="text-brand-500 dark:text-brand-300" />
                {{ __('Welcome back! You are continuing where you left off.') }}
            </span>
            <button type="button" wire:click="restart" class="font-semibold text-brand-600 hover:underline dark:text-brand-300" data-test="start-over">{{ __('Start over') }}</button>
        </div>
    @endif

    @if ($card === null && $session->hadNothingToStudy())
        {{-- Nothing due right now --}}
        <div class="flex flex-col items-center gap-3 rounded-3xl border border-zinc-200 bg-white px-6 py-16 text-center shadow-sm dark:border-zinc-700/70 dark:bg-zinc-900">
            @if ($deck->cards()->exists())
                <span class="flex size-16 items-center justify-center rounded-full bg-green-100 text-green-600 dark:bg-green-500/15 dark:text-green-300">
                    <flux:icon.check-badge class="size-8" />
                </span>
                <h1 class="mt-2 font-serif text-3xl font-medium text-zinc-900 dark:text-white">{{ __('All caught up!') }}</h1>
                <p class="max-w-sm text-zinc-500 dark:text-zinc-400">
                    @if ($this->nextDueAt)
                        {{ __('No cards are due. The next one is due :when.', ['when' => $this->nextDueAt->diffForHumans()]) }}
                    @else
                        {{ __('No cards are due right now.') }}
                    @endif
                </p>
                <div class="mt-3 flex flex-wrap justify-center gap-2">
                    <flux:button icon="arrow-path" wire:click="retake" data-test="practice-anyway">{{ __('Practice anyway') }}</flux:button>
                    <flux:button variant="primary" :href="route('dashboard')" wire:navigate>{{ __('Back to My Reviewers') }}</flux:button>
                </div>
                <p class="text-xs text-zinc-400 dark:text-zinc-500">{{ __('Practice goes through every card without changing your review schedule.') }}</p>
            @else
                <span class="flex size-16 items-center justify-center rounded-full bg-zinc-100 text-zinc-400 dark:bg-zinc-800">
                    <flux:icon.rectangle-stack class="size-8" />
                </span>
                <h1 class="mt-2 font-serif text-3xl font-medium text-zinc-900 dark:text-white">{{ __('Nothing to study yet') }}</h1>
                <p class="max-w-sm text-zinc-500 dark:text-zinc-400">{{ __('This reviewer has no cards. Add a few and come back!') }}</p>
                <flux:button variant="primary" icon="plus" :href="route('decks.show', $deck)" wire:navigate class="mt-3">
                    {{ __('Add cards') }}
                </flux:button>
            @endif
        </div>
    @elseif ($card === null)
        {{-- End-of-session summary --}}
        @php
            $answered = $session->correctCount() + $session->wrongCount();
            $score = $answered > 0 ? (int) round($session->correctCount() / $answered * 100) : 0;
            $ring = 2 * M_PI * 52; // circumference of the score ring
        @endphp

        <div class="flex flex-col items-center gap-5 rounded-3xl border border-zinc-200 bg-white px-6 py-12 text-center shadow-sm dark:border-zinc-700/70 dark:bg-zinc-900" data-test="session-summary">
            {{-- Score ring: share of answers that were right --}}
            <div class="relative size-36">
                <svg viewBox="0 0 120 120" class="size-full -rotate-90" aria-hidden="true">
                    <circle cx="60" cy="60" r="52" fill="none" stroke-width="10" class="stroke-zinc-100 dark:stroke-zinc-800" />
                    <circle cx="60" cy="60" r="52" fill="none" stroke-width="10" stroke-linecap="round" class="stroke-brand-500 transition-[stroke-dashoffset] duration-1000"
                        stroke-dasharray="{{ $ring }}" stroke-dashoffset="{{ $ring * (1 - $score / 100) }}" />
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <span class="text-3xl font-semibold text-zinc-900 tabular-nums dark:text-white">{{ $score }}%</span>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('right') }}</span>
                </div>
            </div>

            <div>
                <h1 class="font-serif text-3xl font-medium text-zinc-900 dark:text-white">{{ __('Session complete!') }}</h1>
                <p class="mt-1 text-zinc-500 dark:text-zinc-400">
                    {{ trans_choice('You reviewed :count card.|You reviewed :count cards.', $session->reviewedCount()) }}
                </p>
                @if ($session->isPractice())
                    <p class="mt-1 text-xs text-zinc-400 dark:text-zinc-500">{{ __('Practice round: your review schedule was not changed.') }}</p>
                @endif
            </div>

            <dl class="grid w-full max-w-sm grid-cols-2 gap-3">
                <div class="rounded-2xl bg-green-50 p-4 dark:bg-green-500/10">
                    <dt class="flex items-center justify-center gap-1 text-sm text-green-700 dark:text-green-300">
                        <flux:icon.check variant="micro" /> {{ __('Right') }}
                    </dt>
                    <dd class="text-3xl font-semibold tabular-nums text-green-800 dark:text-green-200" data-test="summary-correct">{{ $session->correctCount() }}</dd>
                </div>
                <div class="rounded-2xl bg-red-50 p-4 dark:bg-red-500/10">
                    <dt class="flex items-center justify-center gap-1 text-sm text-red-700 dark:text-red-300">
                        <flux:icon.x-mark variant="micro" /> {{ __('Wrong') }}
                    </dt>
                    <dd class="text-3xl font-semibold tabular-nums text-red-800 dark:text-red-200" data-test="summary-wrong">{{ $session->wrongCount() }}</dd>
                </div>
            </dl>

            @php
                $results = $this->results;
            @endphp

            @if ($results['missed'] !== [] || $results['right'] !== [])
                {{-- Card-by-card results: what was missed (with the answer) and what was right --}}
                <div class="w-full max-w-2xl space-y-4 text-start" data-test="session-results">
                    @if ($results['missed'] !== [])
                        <section class="overflow-hidden rounded-2xl border border-red-200 dark:border-red-500/25" data-test="results-missed">
                            <h2 class="flex items-center justify-between gap-2 bg-red-50 px-4 py-2.5 text-sm font-semibold text-red-700 dark:bg-red-500/10 dark:text-red-300">
                                <span class="flex items-center gap-1.5"><flux:icon.x-circle variant="mini" /> {{ __('Cards to review again') }}</span>
                                <span class="tabular-nums">{{ count($results['missed']) }}</span>
                            </h2>
                            <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
                                @foreach ($results['missed'] as $row)
                                    <li class="grid gap-1 px-4 py-3 sm:grid-cols-2 sm:gap-4" wire:key="missed-{{ $row['card']->id }}">
                                        <div class="min-w-0">
                                            <p class="text-xs font-medium tracking-wide text-zinc-400 uppercase dark:text-zinc-500">{{ __('Question') }}</p>
                                            <p class="line-clamp-3 break-words whitespace-pre-line text-zinc-900 dark:text-white">{{ $row['card']->front }}</p>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="flex items-center justify-between gap-2 text-xs font-medium tracking-wide text-zinc-400 uppercase dark:text-zinc-500">
                                                {{ __('Answer') }}
                                                <span class="rounded-full bg-red-100 px-2 py-0.5 normal-case tracking-normal text-red-600 tabular-nums dark:bg-red-500/15 dark:text-red-300" data-test="missed-times">
                                                    {{ trans_choice('Missed :count time|Missed :count times', $row['misses']) }}
                                                </span>
                                            </p>
                                            <p class="line-clamp-3 break-words whitespace-pre-line text-zinc-700 dark:text-zinc-300">{{ $row['card']->back }}</p>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    @if ($results['right'] !== [])
                        <details class="group overflow-hidden rounded-2xl border border-green-200 dark:border-green-500/25" data-test="results-right" @if ($results['missed'] === []) open @endif>
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-2 bg-green-50 px-4 py-2.5 text-sm font-semibold text-green-700 dark:bg-green-500/10 dark:text-green-300 [&::-webkit-details-marker]:hidden">
                                <span class="flex items-center gap-1.5"><flux:icon.check-circle variant="mini" /> {{ __('Right the first time') }}</span>
                                <span class="flex items-center gap-1 tabular-nums">
                                    {{ count($results['right']) }}
                                    <flux:icon.chevron-down variant="micro" class="transition group-open:rotate-180" />
                                </span>
                            </summary>
                            <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
                                @foreach ($results['right'] as $right)
                                    <li class="grid gap-1 px-4 py-3 sm:grid-cols-2 sm:gap-4" wire:key="right-{{ $right->id }}">
                                        <p class="line-clamp-3 break-words whitespace-pre-line text-zinc-900 dark:text-white">{{ $right->front }}</p>
                                        <p class="line-clamp-3 break-words whitespace-pre-line text-zinc-500 dark:text-zinc-400">{{ $right->back }}</p>
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </div>
            @endif

            @if ($this->nextDueAt || $this->newCardsWaiting > 0)
                <p class="flex max-w-md items-start gap-2 rounded-xl bg-zinc-50 px-4 py-3 text-start text-sm text-zinc-600 dark:bg-zinc-800/60 dark:text-zinc-300">
                    <flux:icon.calendar-days variant="mini" class="mt-0.5 shrink-0 text-brand-500 dark:text-brand-300" />
                    <span>
                        @if ($this->nextDueAt)
                            {{ __('Next card due: :date (:when).', ['date' => $this->nextDueAt->toFormattedDayDateString(), 'when' => $this->nextDueAt->diffForHumans()]) }}
                        @endif
                        @if ($this->newCardsWaiting > 0)
                            {{ trans_choice(':count new card is waiting.|:count new cards are waiting.', $this->newCardsWaiting) }}
                        @endif
                    </span>
                </p>
            @endif

            <div class="mt-1 flex flex-wrap justify-center gap-2">
                @if ($this->newCardsWaiting > 0)
                    <flux:button icon="plus" wire:click="restart">{{ __('Study more') }}</flux:button>
                @endif
                @if ($results['missed'] !== [])
                    <flux:button icon="arrow-uturn-left" wire:click="retakeMissed" data-test="retake-missed">{{ __('Retake missed cards') }}</flux:button>
                @endif
                <flux:button icon="arrow-path" wire:click="retake" data-test="retake">{{ __('Retake all cards') }}</flux:button>
                <flux:button variant="primary" :href="route('dashboard')" wire:navigate>{{ __('Back to My Reviewers') }}</flux:button>
            </div>
        </div>
    @else
        {{-- Progress --}}
        <div>
            <div class="mb-2 flex items-center justify-between text-xs font-medium text-zinc-500 dark:text-zinc-400">
                <span class="flex items-center gap-2">
                    {{ $card->isNew() ? __('New card') : __('Review') }}
                    @if ($session->isPractice())
                        <span class="rounded-full bg-brand-500/10 px-2 py-0.5 text-brand-600 dark:text-brand-300" data-test="practice-badge">{{ __('Practice') }}</span>
                    @endif
                </span>
                <span class="flex items-center gap-2">
                    {{-- No countdown: users can take as long as they need on every card --}}
                    <span class="inline-flex items-center gap-1 rounded-full bg-zinc-100 px-2 py-0.5 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400" data-test="no-time-limit" title="{{ __('There is no timer. Take as long as you need.') }}">
                        <flux:icon.clock variant="micro" /> {{ __('No time limit') }}
                    </span>
                    <span class="text-sm text-zinc-500 tabular-nums dark:text-zinc-400" data-test="study-progress" aria-label="{{ $session->isRetry($card->id) ? trans_choice('Another try: :count missed card left|Another try: :count missed cards left', $session->cardsLeft()) : __('Card :n of :total', ['n' => $seen + 1, 'total' => $total]) }}">
                        @if ($session->isRetry($card->id))
                            {{-- Missed cards come back after the first pass; the count of cards stays the same --}}
                            <span class="font-semibold text-red-600 dark:text-red-300">{{ __('Another try') }}</span>
                            · {!! trans_choice(':count missed card left|:count missed cards left', $session->cardsLeft(), ['count' => '<strong class="font-semibold text-zinc-900 dark:text-white">'.$session->cardsLeft().'</strong>']) !!}
                        @else
                            {!! __('Card :n of :total', ['n' => '<strong class="font-semibold text-zinc-900 dark:text-white">'.($seen + 1).'</strong>', 'total' => '<strong class="font-semibold text-zinc-900 dark:text-white">'.$total.'</strong>']) !!}
                        @endif
                    </span>
                </span>
            </div>
            <div class="h-2 w-full overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700/70" aria-hidden="true">
                <div class="h-full rounded-full bg-linear-to-r from-brand-400 to-brand-500 shadow-[0_0_12px] shadow-brand-500/50 transition-all duration-500" style="width: {{ $total > 0 ? ($finished / $total) * 100 : 0 }}%"></div>
            </div>
        </div>

        {{--
            Keyed per showing (a missed card can come back) so the Alpine state resets every time.

            Tap / Space flips the card. Once flipped, swipe (or drag with the mouse):
              ← left  = I got it right  → rated "Good"  (scheduled further out)
              → right = I got it wrong  → rated "Again" (comes back this session)
            Arrow keys do the same without a gesture.
        --}}
        <div
            wire:key="study-card-{{ $card->id }}-{{ $done }}"
            x-data="{
                flipped: false,
                flips: 0,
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
                            // Normally the next card replaces this one. If this card is still on the page
                            // (e.g. the page was changed while it was open), bring it back so you are never stuck.
                            .then(() => { if (this.$el.isConnected && this.busy) { this.busy = false; this.flipped = false; this.dx = 0 } })
                            .catch(() => { this.busy = false; this.dx = 0 })
                    }, this.reduceMotion ? 0 : 320)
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
            x-init="$watch('flipped', () => flips++)"
            x-on:keydown.window="onKeydown($event)"
            {{-- Stop Space from also "clicking" a focused button when it is released. --}}
            x-on:keyup.window="if ($event.code === 'Space' && ! isTyping($event)) $event.preventDefault()"
            class="flex flex-col gap-6"
        >
            <div class="relative">
                {{-- The rest of the stack, peeking out behind the card (shows when the card is swiped away) --}}
                <div aria-hidden="true" class="absolute inset-x-6 -bottom-3 top-3 rounded-3xl border border-zinc-200 bg-zinc-50 dark:border-zinc-700/60 dark:bg-zinc-900/60"></div>
                <div aria-hidden="true" class="absolute inset-x-3 -bottom-1.5 top-1.5 rounded-3xl border border-zinc-200 bg-white dark:border-zinc-700/70 dark:bg-zinc-900/80"></div>

                {{-- The swipe layer: moves and tilts with the finger, separate from the 3D flip inside it. --}}
                <div
                    x-ref="swipe"
                    x-on:pointerdown="down($event)"
                    x-on:pointermove="move($event)"
                    x-on:pointerup="up($event)"
                    x-on:pointercancel="cancel()"
                    x-on:keydown.enter.prevent="flipped = ! flipped"
                    x-bind:style="`transform: translateX(${dx}px) rotate(${dx / 25}deg)`"
                    x-bind:class="dragging && moved ? '' : (busy ? 'transition-[transform,opacity] duration-[380ms] ease-in opacity-0 motion-reduce:transition-none' : 'transition-transform duration-500 ease-[cubic-bezier(0.34,1.4,0.64,1)] motion-reduce:transition-none')"
                    class="study-card-enter relative touch-pan-y select-none perspective-distant focus-visible:outline-none"
                    role="button"
                    tabindex="0"
                    x-bind:aria-pressed="flipped"
                    aria-label="{{ __('Flashcard. Tap or press Space to flip. Then swipe left or press the left arrow if you got it right, swipe right or press the right arrow if you got it wrong.') }}"
                    data-test="study-card"
                >
                    {{-- "Right" / "Wrong" stamps that fade in as the card is dragged --}}
                    <div
                        class="pointer-events-none absolute start-6 top-24 z-10 -rotate-12 rounded-lg border-4 border-green-500 bg-white/80 px-3 py-1 text-xl font-bold uppercase tracking-wider text-green-500 dark:bg-zinc-900/80"
                        x-bind:style="`opacity: ${flipped && dx < 0 ? Math.min(1, -dx / threshold()) : 0}`"
                        style="opacity: 0"
                        aria-hidden="true"
                    >{{ __('Right') }}</div>
                    <div
                        class="pointer-events-none absolute end-6 top-24 z-10 rotate-12 rounded-lg border-4 border-red-500 bg-white/80 px-3 py-1 text-xl font-bold uppercase tracking-wider text-red-500 dark:bg-zinc-900/80"
                        x-bind:style="`opacity: ${flipped && dx > 0 ? Math.min(1, dx / threshold()) : 0}`"
                        style="opacity: 0"
                        aria-hidden="true"
                    >{{ __('Wrong') }}</div>

                    <div
                        class="relative grid min-h-80 cursor-grab transition-transform duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] transform-3d active:cursor-grabbing motion-reduce:transition-none sm:min-h-[32rem] lg:min-h-[38rem]"
                        x-bind:class="[flipped && 'rotate-y-180', flips === 0 ? '' : (flips % 2 ? 'study-flip-lift-a' : 'study-flip-lift-b')]"
                    >
                        {{-- Front: the question --}}
                        <div
                            class="col-start-1 row-start-1 flex flex-col rounded-3xl border border-zinc-200 bg-white p-6 shadow-xl shadow-zinc-900/5 backface-hidden sm:p-10 lg:p-14 dark:border-zinc-700/70 dark:bg-zinc-900 dark:shadow-black/30"
                            x-bind:class="flipped || dx === 0 ? '' : (dx < 0 ? 'ring-2 ring-green-500/50' : 'ring-2 ring-red-500/50')"
                            x-bind:aria-hidden="flipped"
                        >
                            <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-brand-500/10 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-brand-600 dark:text-brand-300">
                                <flux:icon.question-mark-circle variant="micro" />
                                {{ $card->isNew() ? __('New card') : __('Question') }}
                            </span>
                            <p class="my-auto py-8 text-center font-serif text-2xl leading-snug break-words whitespace-pre-line text-zinc-900 sm:text-4xl lg:text-5xl dark:text-white">{{ $card->front }}</p>
                            <p class="flex items-center justify-center gap-1.5 text-xs text-zinc-400 dark:text-zinc-500">
                                <flux:icon.cursor-arrow-rays variant="micro" /> {{ __('Tap to reveal the answer') }}
                            </p>
                        </div>

                        {{-- Back: the answer (pre-rotated so it faces the user once the card turns over) --}}
                        <div
                            class="col-start-1 row-start-1 flex rotate-y-180 flex-col rounded-3xl border border-brand-500/20 bg-linear-to-br from-white to-[#fbf3f3] p-6 shadow-xl shadow-brand-500/10 backface-hidden sm:p-10 lg:p-14 dark:border-brand-400/20 dark:from-zinc-900 dark:to-[#2a1416] dark:shadow-black/30"
                            x-bind:class="! flipped || dx === 0 ? '' : (dx < 0 ? 'ring-2 ring-green-500/60' : 'ring-2 ring-red-500/60')"
                            x-bind:aria-hidden="! flipped"
                        >
                            <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-green-500/10 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-green-700 dark:text-green-300">
                                <flux:icon.light-bulb variant="micro" />
                                {{ __('Answer') }}
                            </span>
                            <p x-bind:class="flipped ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-2'" class="my-auto py-8 text-center font-serif text-2xl leading-snug transition duration-500 delay-200 motion-reduce:transition-none break-words whitespace-pre-line text-zinc-900 sm:text-3xl lg:text-4xl dark:text-white">{{ $card->back }}</p>
                            <p class="line-clamp-1 text-center text-xs text-zinc-400 dark:text-zinc-500">{{ $card->front }}</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Hints (stacked in one spot so they cross-fade) --}}
            <div class="mt-2 grid">
            {{-- Before flipping --}}
            <p x-show="! flipped" x-transition.opacity.duration.300ms class="col-start-1 row-start-1 flex items-center justify-center gap-2 text-sm text-zinc-500 dark:text-zinc-400">
                {{ __('Tap the card to see the answer.') }}
                <kbd class="hidden rounded-md border border-zinc-300 bg-white px-2 py-0.5 font-sans text-xs text-zinc-500 shadow-xs sm:inline dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">Space</kbd>
            </p>

            {{-- After flipping: answering is by swipe (← / → keys also work on desktop) --}}
            <div x-show="flipped" x-cloak x-transition.opacity.duration.300ms class="col-start-1 row-start-1 flex items-center justify-center gap-3 text-sm">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-3 py-1.5 font-semibold text-green-700 dark:bg-green-500/15 dark:text-green-300">
                    <flux:icon.arrow-left variant="micro" /> {{ __('Right') }}
                </span>
                <span class="text-zinc-500 dark:text-zinc-400">{{ __('Swipe the card') }}</span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-3 py-1.5 font-semibold text-red-600 dark:bg-red-500/15 dark:text-red-300">
                    {{ __('Wrong') }} <flux:icon.arrow-right variant="micro" />
                </span>
            </div>
            </div>
        </div>
    @endif
    {{-- "Leave this session?" --}}
    <flux:modal name="leave-session" variant="bare" class="alert-dialog" data-test="leave-session">
        <x-alert-panel tone="brand" icon="pause" :title="__('Leave this study session?')">
            {{ __('You have answered :done of :total cards. Your answers so far are already saved.', ['done' => $seen, 'total' => $total]) }}

            {{-- How far along: the same bar as on the page --}}
            <div class="mx-auto mt-4 h-1.5 w-40 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700/70" aria-hidden="true">
                <div class="h-full rounded-full bg-linear-to-r from-brand-400 to-brand-500" style="width: {{ $total > 0 ? ($finished / $total) * 100 : 0 }}%"></div>
            </div>

            <x-slot:actions>
                <div class="grid w-full gap-2">
                    <flux:modal.close>
                        <flux:button variant="primary" icon="play" class="w-full" data-test="keep-studying">{{ __('Keep studying') }}</flux:button>
                    </flux:modal.close>
                    <div class="grid grid-cols-2 gap-2">
                        <flux:button icon="bookmark" class="w-full" x-on:click="leaving = true; $wire.leave(to, true)" data-test="resume-later">
                            {{ __('Resume later') }}
                        </flux:button>
                        <flux:button variant="ghost" icon="stop-circle" class="w-full text-red-600! hover:bg-red-500/10! dark:text-red-400!" x-on:click="leaving = true; $wire.leave(to, false)" data-test="end-session">
                            {{ __('End session') }}
                        </flux:button>
                    </div>
                    <p class="pt-1 text-center text-xs text-zinc-500 dark:text-zinc-400">
                        {{ __('Resume later keeps your place. End session starts fresh next time.') }}
                    </p>
                </div>
            </x-slot:actions>
        </x-alert-panel>
    </flux:modal>
</div>
