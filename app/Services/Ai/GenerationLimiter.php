<?php

namespace App\Services\Ai;

use App\Models\User;
use Illuminate\Cache\RateLimiter;

/**
 * Protects the free AI quota: each user may run a limited number of
 * generations per rolling 24 hours (config services.gemini.daily_limit).
 */
class GenerationLimiter
{
    private const DECAY_SECONDS = 86400;

    public function __construct(
        private readonly RateLimiter $limiter,
        private readonly int $maxPerDay,
    ) {}

    public function maxPerDay(): int
    {
        return $this->maxPerDay;
    }

    public function remaining(User $user): int
    {
        return $this->limiter->remaining($this->key($user), $this->maxPerDay);
    }

    public function tooMany(User $user): bool
    {
        return $this->limiter->tooManyAttempts($this->key($user), $this->maxPerDay);
    }

    /**
     * Seconds until the user can generate again.
     */
    public function availableIn(User $user): int
    {
        return $this->limiter->availableIn($this->key($user));
    }

    /**
     * Count one generation. Every call to the AI provider counts, even failed ones,
     * because they use the shared quota too.
     */
    public function hit(User $user): void
    {
        $this->limiter->hit($this->key($user), self::DECAY_SECONDS);
    }

    /**
     * Give back one generation, e.g. when the provider was overloaded and did no work.
     */
    public function refund(User $user): void
    {
        if ($this->limiter->attempts($this->key($user)) > 0) {
            $this->limiter->decrement($this->key($user), self::DECAY_SECONDS);
        }
    }

    private function key(User $user): string
    {
        return 'ai-card-generation:'.$user->id;
    }
}
