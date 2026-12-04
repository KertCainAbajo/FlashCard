<?php

namespace App\Services\Ai;

use App\Enums\QuestionStyle;
use InvalidArgumentException;

final class GenerationOptions
{
    public const MIN_CARDS = 5;

    public const MAX_CARDS = 30;

    public function __construct(
        public readonly int $count = 10,
        public readonly QuestionStyle $style = QuestionStyle::QuestionAnswer,
    ) {
        if ($count < self::MIN_CARDS || $count > self::MAX_CARDS) {
            throw new InvalidArgumentException('Card count must be between '.self::MIN_CARDS.' and '.self::MAX_CARDS.'.');
        }
    }
}
