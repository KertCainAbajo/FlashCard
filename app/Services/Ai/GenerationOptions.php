<?php

namespace App\Services\Ai;

use App\Enums\QuestionStyle;
use InvalidArgumentException;

final class GenerationOptions
{
    public const MIN_CARDS = 1;

    /**
     * Not a user-facing limit: only a guard so one request can't carry an absurd
     * number of cards. The model's own output limit is reached long before this.
     */
    public const SAFETY_MAX_CARDS = 1000;

    /**
     * @param  int|null  $count  how many cards to make; null = as many as the file supports
     */
    public function __construct(
        public readonly ?int $count = null,
        public readonly QuestionStyle $style = QuestionStyle::QuestionAnswer,
    ) {
        if ($count !== null && $count < self::MIN_CARDS) {
            throw new InvalidArgumentException('Card count must be at least '.self::MIN_CARDS.'.');
        }
    }

    /**
     * The most cards to keep from the model's answer.
     */
    public function limit(): int
    {
        return min($this->count ?? self::SAFETY_MAX_CARDS, self::SAFETY_MAX_CARDS);
    }
}
