<?php

namespace App\Support;

use App\Models\Card;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Storage caps per account (config app.limits), so one account, or a script using it,
 * cannot fill the database. Items in the Trash count too: they are still stored until
 * they are deleted permanently.
 *
 * The caps are far above what a student needs, so normal use never meets them.
 */
class Quota
{
    public static function maxReviewers(): int
    {
        return max(1, (int) config('app.limits.reviewers'));
    }

    public static function maxCards(): int
    {
        return max(1, (int) config('app.limits.cards'));
    }

    /**
     * Throws a validation error on $field when the user cannot make another reviewer.
     */
    public static function ensureCanAddReviewer(User $user, string $field): void
    {
        if ($user->decks()->withTrashed()->count() >= self::maxReviewers()) {
            throw ValidationException::withMessages([
                $field => __('You have reached the limit of :max reviewers (the Trash counts too). Delete some permanently to make room.', ['max' => number_format(self::maxReviewers())]),
            ]);
        }
    }

    /**
     * Throws a validation error on $field when $adding more cards would pass the user's cap.
     */
    public static function ensureCanAddCards(User $user, int $adding, string $field): void
    {
        if (self::cardCount($user) + $adding > self::maxCards()) {
            throw ValidationException::withMessages([
                $field => __('You have reached the limit of :max cards (the Trash counts too). Delete some permanently to make room.', ['max' => number_format(self::maxCards())]),
            ]);
        }
    }

    public static function cardCount(User $user): int
    {
        return Card::withTrashed()
            ->whereIn('deck_id', $user->decks()->withTrashed()->select('id'))
            ->count();
    }
}
