<?php

use App\Enums\Rating;
use App\Models\Card;
use App\Services\SpacedRepetition;
use Carbon\CarbonImmutable;
use Tests\TestCase;

// Boots the app (casts, dates) but never touches the database: schedule() only changes the model in memory.
uses(TestCase::class);

beforeEach(function () {
    $this->srs = new SpacedRepetition;
    $this->now = CarbonImmutable::parse('2026-01-10 09:30:00');
});

/**
 * An unsaved card in the given scheduling state.
 */
function cardWith(int $repetitions = 0, int $interval = 0, float $ease = 2.5): Card
{
    $card = new Card(['front' => 'Q', 'back' => 'A']);
    $card->repetitions = $repetitions;
    $card->interval = $interval;
    $card->ease_factor = $ease;
    $card->due_at = $repetitions === 0 && $interval === 0 ? null : CarbonImmutable::parse('2026-01-01');

    return $card;
}

describe('a new card (first review)', function () {
    test('again', function () {
        $card = cardWith();
        $this->srs->schedule($card, Rating::Again, $this->now);

        expect($card->repetitions)->toBe(0)
            ->and($card->interval)->toBe(1)
            ->and($card->ease_factor)->toBe(2.18) // 2.5 + (0.1 - 3 * (0.08 + 3 * 0.02)) = 2.5 - 0.32
            ->and($card->due_at->toDateTimeString())->toBe('2026-01-11 09:30:00');
    });

    test('hard', function () {
        $card = cardWith();
        $this->srs->schedule($card, Rating::Hard, $this->now);

        expect($card->repetitions)->toBe(1)
            ->and($card->interval)->toBe(1) // 1 * 0.8 = 0.8, minimum 1
            ->and($card->ease_factor)->toBe(2.36) // 2.5 - 0.14
            ->and($card->due_at->toDateTimeString())->toBe('2026-01-11 09:30:00');
    });

    test('good', function () {
        $card = cardWith();
        $this->srs->schedule($card, Rating::Good, $this->now);

        expect($card->repetitions)->toBe(1)
            ->and($card->interval)->toBe(1)
            ->and($card->ease_factor)->toBe(2.5) // unchanged
            ->and($card->due_at->toDateTimeString())->toBe('2026-01-11 09:30:00');
    });

    test('easy', function () {
        $card = cardWith();
        $this->srs->schedule($card, Rating::Easy, $this->now);

        expect($card->repetitions)->toBe(1)
            ->and($card->interval)->toBe(1) // round(1 * 1.3) = 1
            ->and($card->ease_factor)->toBe(2.6) // 2.5 + 0.1
            ->and($card->due_at->toDateTimeString())->toBe('2026-01-11 09:30:00');
    });
});

describe('second review (interval becomes 6)', function () {
    test('again resets the card', function () {
        $card = cardWith(repetitions: 1, interval: 1);
        $this->srs->schedule($card, Rating::Again, $this->now);

        expect($card->repetitions)->toBe(0)->and($card->interval)->toBe(1);
    });

    test('hard', function () {
        $card = cardWith(repetitions: 1, interval: 1);
        $this->srs->schedule($card, Rating::Hard, $this->now);

        expect($card->repetitions)->toBe(2)
            ->and($card->interval)->toBe(5) // round(6 * 0.8) = round(4.8)
            ->and($card->due_at->toDateTimeString())->toBe('2026-01-15 09:30:00');
    });

    test('good', function () {
        $card = cardWith(repetitions: 1, interval: 1);
        $this->srs->schedule($card, Rating::Good, $this->now);

        expect($card->repetitions)->toBe(2)
            ->and($card->interval)->toBe(6)
            ->and($card->due_at->toDateTimeString())->toBe('2026-01-16 09:30:00');
    });

    test('easy', function () {
        $card = cardWith(repetitions: 1, interval: 1);
        $this->srs->schedule($card, Rating::Easy, $this->now);

        expect($card->repetitions)->toBe(2)
            ->and($card->interval)->toBe(8) // round(6 * 1.3) = round(7.8)
            ->and($card->due_at->toDateTimeString())->toBe('2026-01-18 09:30:00');
    });
});

describe('third review and later (interval * ease)', function () {
    test('again resets the card', function () {
        $card = cardWith(repetitions: 2, interval: 6);
        $this->srs->schedule($card, Rating::Again, $this->now);

        expect($card->repetitions)->toBe(0)
            ->and($card->interval)->toBe(1)
            ->and($card->due_at->toDateTimeString())->toBe('2026-01-11 09:30:00');
    });

    test('hard', function () {
        $card = cardWith(repetitions: 2, interval: 6);
        $this->srs->schedule($card, Rating::Hard, $this->now);

        expect($card->repetitions)->toBe(3)
            ->and($card->interval)->toBe(12); // round(round(6 * 2.5) * 0.8) = round(15 * 0.8)
    });

    test('good', function () {
        $card = cardWith(repetitions: 2, interval: 6);
        $this->srs->schedule($card, Rating::Good, $this->now);

        expect($card->repetitions)->toBe(3)
            ->and($card->interval)->toBe(15) // round(6 * 2.5)
            ->and($card->due_at->toDateTimeString())->toBe('2026-01-25 09:30:00');
    });

    test('easy', function () {
        $card = cardWith(repetitions: 2, interval: 6);
        $this->srs->schedule($card, Rating::Easy, $this->now);

        expect($card->repetitions)->toBe(3)
            ->and($card->interval)->toBe(20); // round(15 * 1.3) = round(19.5)
    });

    test('the interval uses the ease from before this review', function () {
        $card = cardWith(repetitions: 5, interval: 10, ease: 2.0);
        $this->srs->schedule($card, Rating::Easy, $this->now);

        expect($card->interval)->toBe(26) // round(round(10 * 2.0) * 1.3), not using the new 2.1
            ->and($card->ease_factor)->toBe(2.1);
    });
});

describe('ease factor', function () {
    test('changes by the expected amount for each rating', function (Rating $rating, float $expected) {
        expect(SpacedRepetition::nextEase(2.5, $rating))->toBe($expected);
    })->with([
        'again' => [Rating::Again, 2.18],
        'hard' => [Rating::Hard, 2.36],
        'good' => [Rating::Good, 2.5],
        'easy' => [Rating::Easy, 2.6],
    ]);

    test('never drops below 1.3', function (Rating $rating) {
        $card = cardWith(repetitions: 4, interval: 10, ease: 1.3);
        $this->srs->schedule($card, $rating, $this->now);

        expect($card->ease_factor)->toBe(1.3);
    })->with([Rating::Again, Rating::Hard]);

    test('is clamped to the floor when the drop would go below it', function () {
        // 1.4 - 0.32 = 1.08, clamped to 1.3
        expect(SpacedRepetition::nextEase(1.4, Rating::Again))->toBe(1.3);
    });

    test('keeps falling with repeated "again" until it hits the floor', function () {
        $card = cardWith();

        foreach (range(1, 10) as $_) {
            $this->srs->schedule($card, Rating::Again, $this->now);
        }

        expect($card->ease_factor)->toBe(1.3)
            ->and($card->interval)->toBe(1)
            ->and($card->repetitions)->toBe(0);
    });

    test('has no upper limit and grows with easy ratings', function () {
        expect(SpacedRepetition::nextEase(3.0, Rating::Easy))->toBe(3.1);
    });
});

test('hard never produces an interval below 1 day', function () {
    $card = cardWith(repetitions: 5, interval: 1, ease: 1.3);
    $this->srs->schedule($card, Rating::Hard, $this->now);

    // round(1 * 1.3) = 1, then 1 * 0.8 = 0.8 -> min 1
    expect($card->interval)->toBe(1);
});

test('intervals are capped so due dates cannot overflow', function () {
    $card = cardWith(repetitions: 30, interval: 30000, ease: 3.0);
    $this->srs->schedule($card, Rating::Easy, $this->now);

    expect($card->interval)->toBe(SpacedRepetition::MAX_INTERVAL_DAYS);
});

test('a growing card follows 1, 6, 15, 38 days with "good"', function () {
    $card = cardWith();
    $intervals = [];

    foreach (range(1, 4) as $_) {
        $this->srs->schedule($card, Rating::Good, $this->now);
        $intervals[] = $card->interval;
    }

    expect($intervals)->toBe([1, 6, 15, 38]); // 15 * 2.5 = 37.5 -> 38
});
