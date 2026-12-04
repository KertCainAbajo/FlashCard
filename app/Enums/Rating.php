<?php

namespace App\Enums;

/**
 * How well the user remembered a card. The value is what is stored in reviews.rating.
 */
enum Rating: int
{
    case Again = 1;
    case Hard = 2;
    case Good = 3;
    case Easy = 4;

    public function label(): string
    {
        return match ($this) {
            self::Again => __('Again'),
            self::Hard => __('Hard'),
            self::Good => __('Good'),
            self::Easy => __('Easy'),
        };
    }
}
