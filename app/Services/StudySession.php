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
 * only ids and counters, never models.
 */
final class StudySession implements Wireable
{
    /**
     * @param  list<int>  $queue  card ids still to show; the first one is the current card
     * @param  array<int, int>  $ratingCounts  rating value => how many times it was given
     * @param  list<int>  $reviewedCardIds  distinct cards rated at least once
     */
    public function __construct(
        public readonly int $deckId,
        private array $queue = [],
        private array $ratingCounts = [1 => 0, 2 => 0, 3 => 0, 4 => 0],
        private array $reviewedCardIds = [],
    ) {}

    /**
     * Start a session with the deck's due cards plus up to 20 new ones.
     */
    public static function start(Deck $deck, ?CarbonInterface $now = null): self
    {
        return new self($deck->id, $deck->studyQueue($now));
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
     * Rate the current card: schedules it, logs the review, and moves on.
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

        $scheduler->review($card, $rating, $user);

        array_shift($this->queue);

        if ($rating === Rating::Again) {
            $this->queue[] = $card->id;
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
     * @return array{deckId: int, queue: list<int>, ratingCounts: array<int, int>, reviewedCardIds: list<int>}
     */
    public function toLivewire(): array
    {
        return [
            'deckId' => $this->deckId,
            'queue' => $this->queue,
            'ratingCounts' => $this->ratingCounts,
            'reviewedCardIds' => $this->reviewedCardIds,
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

        return new self(
            is_numeric($value['deckId'] ?? null) ? (int) $value['deckId'] : 0,
            self::intList(self::arrayFrom($value, 'queue')),
            $counts,
            self::intList(self::arrayFrom($value, 'reviewedCardIds')),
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
