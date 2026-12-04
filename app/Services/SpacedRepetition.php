<?php

namespace App\Services;

use App\Enums\Rating;
use App\Models\Card;
use App\Models\Review;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Simplified SM-2 scheduling.
 *
 *  - Again: repetitions = 0, interval = 1 (the study session also shows the card again).
 *  - Otherwise: repetitions += 1; interval = 1, then 6, then round(interval * ease).
 *    Hard: interval *= 0.8 (min 1). Easy: interval *= 1.3.
 *  - ease = max(1.3, ease + (0.1 - (4 - r) * (0.08 + (4 - r) * 0.02))), for every rating.
 *  - due_at = now + interval days.
 *
 * The interval is computed with the ease the card had *before* this review;
 * the new ease applies from the next review on.
 */
class SpacedRepetition
{
    public const MIN_EASE = 1.3;

    /**
     * Upper bound for an interval (about 100 years) so due_at can never overflow.
     */
    public const MAX_INTERVAL_DAYS = 36500;

    /**
     * Apply a rating to the card, save it, and log a review row. Returns the review.
     */
    public function review(Card $card, Rating|int $rating, User $user, ?CarbonInterface $now = null): Review
    {
        $rating = $rating instanceof Rating ? $rating : Rating::from($rating);
        $now = CarbonImmutable::instance($now ?? now());

        return DB::transaction(function () use ($card, $rating, $user, $now): Review {
            $this->schedule($card, $rating, $now);
            $card->save();

            return Review::create([
                'card_id' => $card->id,
                'user_id' => $user->id,
                'rating' => $rating->value,
                'reviewed_at' => $now,
            ]);
        });
    }

    /**
     * Update the card's scheduling fields in memory (nothing is saved).
     */
    public function schedule(Card $card, Rating $rating, CarbonInterface $now): void
    {
        $ease = (float) $card->ease_factor;

        if ($rating === Rating::Again) {
            $repetitions = 0;
            $interval = 1;
        } else {
            $repetitions = $card->repetitions + 1;

            $interval = match ($repetitions) {
                1 => 1,
                2 => 6,
                default => (int) round($card->interval * $ease),
            };

            $interval = match ($rating) {
                Rating::Hard => max(1, (int) round($interval * 0.8)),
                Rating::Easy => (int) round($interval * 1.3),
                default => $interval,
            };
        }

        $interval = min(max(1, $interval), self::MAX_INTERVAL_DAYS);

        $card->repetitions = $repetitions;
        $card->interval = $interval;
        $card->ease_factor = self::nextEase($ease, $rating);
        $card->due_at = CarbonImmutable::instance($now)->addDays($interval);
    }

    /**
     * The new ease factor, rounded to the 2 decimals the column stores.
     */
    public static function nextEase(float $ease, Rating $rating): float
    {
        $q = 4 - $rating->value;

        return round(max(self::MIN_EASE, $ease + (0.1 - $q * (0.08 + $q * 0.02))), 2);
    }
}
