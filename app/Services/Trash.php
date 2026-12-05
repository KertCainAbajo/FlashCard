<?php

namespace App\Services;

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The user's Trash: decks and cards they deleted (soft-deleted), which can be
 * restored or deleted forever.
 *
 * - A trashed deck keeps its cards; restoring the deck brings them back.
 * - A trashed card is listed on its own while its deck is still active.
 *   Cards that were trashed inside a deck that is now trashed too come back
 *   to the list when that deck is restored.
 * - Deleting forever removes the rows; a deck's cards and all reviews go with it
 *   (foreign keys cascade).
 */
final class Trash
{
    /**
     * Trashed decks, most recently deleted first, with how many cards they hold.
     *
     * @return Collection<int, Deck>
     */
    public function decks(User $user): Collection
    {
        return $user->decks()
            ->onlyTrashed()
            ->withCount('cards')
            ->latest('deleted_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Trashed cards whose deck is still active (not in the Trash itself),
     * most recently deleted first, with their deck loaded.
     *
     * @return Builder<Card>
     */
    public function cards(User $user): Builder
    {
        return $this->trashedCards($user)
            ->with('deck:id,title')
            ->latest('deleted_at')
            ->orderByDesc('id');
    }

    /**
     * Number of items shown in the Trash.
     */
    public function count(User $user): int
    {
        return $user->decks()->onlyTrashed()->count() + $this->trashedCards($user)->count();
    }

    public function findDeck(User $user, int $deckId): Deck
    {
        return $user->decks()->onlyTrashed()->findOrFail($deckId);
    }

    public function findCard(User $user, int $cardId): Card
    {
        return $this->trashedCards($user)->with('deck')->findOrFail($cardId);
    }

    /**
     * The user's trashed cards in active decks, unordered (safe for bulk
     * UPDATE / DELETE on every database).
     *
     * @return Builder<Card>
     */
    private function trashedCards(User $user): Builder
    {
        return Card::onlyTrashed()
            ->whereHas('deck', fn (Builder $deck) => $deck->where('user_id', $user->id)); // active decks only
    }

    public function restoreDeck(Deck $deck): void
    {
        $deck->restore();
    }

    public function restoreCard(Card $card): void
    {
        $card->restore();
    }

    public function forceDeleteDeck(Deck $deck): void
    {
        $deck->forceDelete();
    }

    public function forceDeleteCard(Card $card): void
    {
        $card->forceDelete();
    }

    /**
     * Put everything back: every trashed deck, then every trashed card in the
     * user's decks (including cards trashed inside those decks).
     *
     * @return int how many Trash items were restored (as listed before restoring)
     */
    public function restoreAll(User $user): int
    {
        return DB::transaction(function () use ($user): int {
            $count = $this->count($user);

            $user->decks()->onlyTrashed()->restore();
            $this->trashedCards($user)->restore();

            return $count;
        });
    }

    /**
     * Delete everything in the Trash forever.
     *
     * @return int how many Trash items were deleted (as listed before deleting)
     */
    public function empty(User $user): int
    {
        return DB::transaction(function () use ($user): int {
            $count = $this->count($user);

            // Cards first: their whereHas only matches active decks.
            $this->trashedCards($user)->forceDelete();
            // Each trashed deck takes all its cards (and their reviews) with it.
            $user->decks()->onlyTrashed()->forceDelete();

            return $count;
        });
    }
}
