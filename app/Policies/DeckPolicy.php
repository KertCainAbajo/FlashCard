<?php

namespace App\Policies;

use App\Models\Deck;
use App\Models\User;

/**
 * Users may only see and change their own decks. Cards have no policy of
 * their own: anything done to a card is authorized against its deck.
 */
class DeckPolicy
{
    /**
     * Determine whether the user can list decks (always their own).
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the deck, its cards and study it.
     */
    public function view(User $user, Deck $deck): bool
    {
        return $this->owns($user, $deck);
    }

    /**
     * Determine whether the user can create decks.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the deck and add / edit / delete its cards.
     */
    public function update(User $user, Deck $deck): bool
    {
        return $this->owns($user, $deck);
    }

    /**
     * Determine whether the user can delete the deck.
     */
    public function delete(User $user, Deck $deck): bool
    {
        return $this->owns($user, $deck);
    }

    /**
     * Determine whether the user can restore the deck from the Trash.
     */
    public function restore(User $user, Deck $deck): bool
    {
        return $this->owns($user, $deck);
    }

    /**
     * Determine whether the user can delete the deck forever (from the Trash).
     */
    public function forceDelete(User $user, Deck $deck): bool
    {
        return $this->owns($user, $deck);
    }

    private function owns(User $user, Deck $deck): bool
    {
        return $user->id === $deck->user_id;
    }
}
