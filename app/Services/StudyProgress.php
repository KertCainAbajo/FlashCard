<?php

namespace App\Services;

use Illuminate\Support\Facades\Session;

/**
 * Keeps an unfinished study session in the user's (server-side) session, so leaving
 * the study page mid-way and coming back later picks up at the same card.
 *
 * Saved after every answer. Forgotten when the session ends, is ended on purpose
 * ("End session"), or is older than a day (the cards that are due will have changed).
 */
final class StudyProgress
{
    private const KEY = 'study_progress';

    private const MAX_AGE_SECONDS = 86400;

    /**
     * The saved session for this deck, if there is a recent unfinished one.
     */
    public static function get(int $deckId): ?StudySession
    {
        $saved = Session::get(self::KEY.'.'.$deckId);

        if (! is_array($saved) || ! is_int($saved['saved_at'] ?? null) || time() - $saved['saved_at'] > self::MAX_AGE_SECONDS) {
            return null;
        }

        $session = StudySession::fromLivewire($saved['state'] ?? null);

        return $session->deckId === $deckId && ! $session->isFinished() ? $session : null;
    }

    /**
     * Save the session, or forget it once it is finished.
     */
    public static function save(StudySession $session): void
    {
        if ($session->isFinished()) {
            self::forget($session->deckId);

            return;
        }

        Session::put(self::KEY.'.'.$session->deckId, [
            'state' => $session->toLivewire(),
            'saved_at' => time(),
        ]);
    }

    public static function forget(int $deckId): void
    {
        Session::forget(self::KEY.'.'.$deckId);
    }

    /**
     * Where each paused session is up to, for the "Paused" tags on My Reviewers.
     *
     * @param  iterable<int>  $deckIds
     * @return array<int, array{done: int, total: int}>
     */
    public static function summaries(iterable $deckIds): array
    {
        $summaries = [];

        foreach ($deckIds as $deckId) {
            $session = self::get($deckId);

            if ($session !== null && $session->reviewsCount() > 0) {
                $summaries[$deckId] = [
                    'done' => $session->reviewedCount(),
                    'total' => $session->totalCards(),
                ];
            }
        }

        return $summaries;
    }
}
