<?php

namespace App\Services;

use App\Enums\Rating;
use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use Carbon\CarbonInterface;
use Livewire\Wireable;

/**
 * The state of one study session: which cards are left (the head of the queue is
 * the current card), and what has been rated so far.
 *
 * Stored on the Livewire study component between requests (Wireable), so it holds
 * only ids and counters, never models. The same array is kept in the user's session
 * so an unfinished session can be resumed later (see the study page).
 *
 * A practice session (a "retake") goes through every card again without changing
 * the review schedule or the study history.
 */
final class StudySession implements Wireable
{
    /**
     * @param  list<int>  $queue  card ids still to show; the first one is the current card
     * @param  array<int, int>  $ratingCounts  rating value => how many times it was given
     * @param  list<int>  $reviewedCardIds  distinct cards rated at least once, in the order first answered
     * @param  array<int, int>  $misses  card id => how many times it was answered wrong ("Again")
     */
    public function __construct(
        public readonly int $deckId,
        private array $queue = [],
        private array $ratingCounts = [1 => 0, 2 => 0, 3 => 0, 4 => 0],
        private array $reviewedCardIds = [],
        private bool $practice = false,
        private array $misses = [],
    ) {}

    /**
     * Start a session with the deck's due cards plus up to 20 new ones.
     */
    public static function start(Deck $deck, ?CarbonInterface $now = null): self
    {
        return new self($deck->id, $deck->studyQueue($now));
    }

    /**
     * A retake: every card in the deck (oldest first), or only the given cards,
     * as practice that leaves the schedule alone.
     *
     * @param  list<int>|null  $only
     */
    public static function practice(Deck $deck, ?array $only = null): self
    {
        $ids = $deck->cards()
            ->when($only !== null, fn ($query) => $query->whereIn('id', $only))
            ->orderBy('id')->pluck('id')->map(intval(...))->all();

        return new self($deck->id, array_values($ids), practice: true);
    }

    public function isPractice(): bool
    {
        return $this->practice;
    }

    public function currentCardId(): ?int
    {
        return $this->queue[0] ?? null;
    }

    public function isFinished(): bool
    {
        return $this->queue === [];
    }

    /**
     * True when the session never had anything to study.
     */
    public function hadNothingToStudy(): bool
    {
        return $this->isFinished() && $this->reviewsCount() === 0;
    }

    public function remainingCount(): int
    {
        return count($this->queue);
    }

    /**
     * Rate the current card: schedules it, logs the review, and moves on
     * (a practice session only counts the answer).
     * An "Again" card goes to the back of the queue so it comes up again this session.
     *
     * Returns false (and changes nothing) if $card is not the current card, which
     * protects against double-clicks and stale browser tabs.
     */
    public function rate(Card $card, Rating $rating, User $user, SpacedRepetition $scheduler): bool
    {
        if ($card->id !== $this->currentCardId() || $card->deck_id !== $this->deckId) {
            return false;
        }

        if (! $this->practice) {
            $scheduler->review($card, $rating, $user);
        }

        array_shift($this->queue);

        if ($rating === Rating::Again) {
            $this->queue[] = $card->id;
            $this->misses[$card->id] = ($this->misses[$card->id] ?? 0) + 1;
        }

        $this->ratingCounts[$rating->value]++;

        if (! in_array($card->id, $this->reviewedCardIds, true)) {
            $this->reviewedCardIds[] = $card->id;
        }

        return true;
    }

    /**
     * Drop the current card without rating it (e.g. it was deleted in another tab).
     */
    public function skipCurrent(): void
    {
        $skipped = array_shift($this->queue);

        // An "Again" card can be queued more than once; remove every copy.
        $this->queue = array_values(array_filter($this->queue, fn (int $id): bool => $id !== $skipped));
    }

    /**
     * Number of distinct cards rated this session.
     */
    public function reviewedCount(): int
    {
        return count($this->reviewedCardIds);
    }

    /**
     * Cards rated this session, in the order they were first answered.
     *
     * @return list<int>
     */
    public function reviewedCardIds(): array
    {
        return $this->reviewedCardIds;
    }

    /**
     * How many times each card was answered wrong (only cards missed at least once).
     *
     * @return array<int, int> card id => misses
     */
    public function misses(): array
    {
        return $this->misses;
    }

    /**
     * Distinct cards in this session. Unlike the number of answers, this does not grow
     * when a missed card is shown again.
     */
    public function totalCards(): int
    {
        return count(array_unique([...$this->reviewedCardIds, ...$this->queue]));
    }

    /**
     * Distinct cards still to get right (not seen yet, or missed and waiting for another try).
     */
    public function cardsLeft(): int
    {
        return count(array_unique($this->queue));
    }

    /**
     * True when the card was already answered this session (wrong), so this is another try.
     */
    public function isRetry(int $cardId): bool
    {
        return in_array($cardId, $this->reviewedCardIds, true);
    }

    /**
     * Total ratings given, counting repeats of "Again" cards.
     */
    public function reviewsCount(): int
    {
        return array_sum($this->ratingCounts);
    }

    /**
     * @return array<int, int> rating value (1-4) => count
     */
    public function ratingCounts(): array
    {
        return $this->ratingCounts;
    }

    public function countFor(Rating $rating): int
    {
        return $this->ratingCounts[$rating->value] ?? 0;
    }

    /**
     * Answers the user got right (any rating except "Again").
     */
    public function correctCount(): int
    {
        return $this->reviewsCount() - $this->wrongCount();
    }

    /**
     * Answers the user got wrong ("Again"). A card missed twice counts twice.
     */
    public function wrongCount(): int
    {
        return $this->countFor(Rating::Again);
    }

    /**
     * @return array{deckId: int, queue: list<int>, ratingCounts: array<int, int>, reviewedCardIds: list<int>, practice: bool, misses: array<int, int>}
     */
    public function toLivewire(): array
    {
        return [
            'deckId' => $this->deckId,
            'queue' => $this->queue,
            'ratingCounts' => $this->ratingCounts,
            'reviewedCardIds' => $this->reviewedCardIds,
            'practice' => $this->practice,
            'misses' => $this->misses,
        ];
    }

    /**
     * @param  mixed  $value
     */
    public static function fromLivewire($value): static
    {
        $value = is_array($value) ? $value : [];

        $counts = [1 => 0, 2 => 0, 3 => 0, 4 => 0];

        foreach (self::arrayFrom($value, 'ratingCounts') as $rating => $count) {
            if (isset($counts[(int) $rating]) && is_numeric($count)) {
                $counts[(int) $rating] = (int) $count;
            }
        }

        $misses = [];

        foreach (self::arrayFrom($value, 'misses') as $cardId => $count) {
            if (is_numeric($cardId) && is_numeric($count) && (int) $count > 0) {
                $misses[(int) $cardId] = (int) $count;
            }
        }

        return new self(
            is_numeric($value['deckId'] ?? null) ? (int) $value['deckId'] : 0,
            self::intList(self::arrayFrom($value, 'queue')),
            $counts,
            self::intList(self::arrayFrom($value, 'reviewedCardIds')),
            ($value['practice'] ?? false) === true,
            $misses,
        );
    }

    /**
     * @param  array<mixed>  $value
     * @return array<mixed>
     */
    private static function arrayFrom(array $value, string $key): array
    {
        return is_array($value[$key] ?? null) ? $value[$key] : [];
    }

    /**
     * @param  array<mixed>  $values
     * @return list<int>
     */
    private static function intList(array $values): array
    {
        return array_values(array_map(intval(...), array_filter($values, is_numeric(...))));
    }
}
