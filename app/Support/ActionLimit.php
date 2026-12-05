<?php

namespace App\Support;

use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Per-user limits on actions that write to the database (adding cards, making reviewers...).
 *
 * The whole site already has a request limit (the "web" limiter, see AppServiceProvider).
 * These are tighter, per action, and far above what a person can do by hand, so only
 * scripts and stuck keys ever meet them.
 */
class ActionLimit
{
    /** @var array<string, int> Allowed per minute, per user. */
    public const PER_MINUTE = [
        'create-reviewer' => 20,
        'update-reviewer' => 30,
        'add-card' => 60,
        'edit-card' => 60,
        'delete' => 60,
        'trash' => 60,
        'rate' => 120,
        'save-generated' => 10,
        'profile' => 10,
    ];

    /**
     * Counts one $action for the signed-in user. Past the limit, throws a validation error
     * on $field that says how long to wait.
     */
    public static function hit(string $action, string $field): void
    {
        if (! self::allows($action)) {
            throw ValidationException::withMessages([$field => self::message($action)]);
        }
    }

    /**
     * For actions without a form (buttons): counts one $action and returns false past the
     * limit, after showing a toast that says how long to wait.
     */
    public static function attempt(string $action): bool
    {
        if (self::allows($action)) {
            return true;
        }

        Flux::toast(variant: 'danger', text: self::message($action));

        return false;
    }

    private static function allows(string $action): bool
    {
        $key = self::key($action);

        if (RateLimiter::tooManyAttempts($key, self::PER_MINUTE[$action] ?? 30)) {
            return false;
        }

        RateLimiter::hit($key, 60);

        return true;
    }

    private static function message(string $action): string
    {
        return __('You are going too fast. Wait :seconds seconds and try again.', ['seconds' => max(1, RateLimiter::availableIn(self::key($action)))]);
    }

    private static function key(string $action): string
    {
        return 'action:'.$action.':'.(Auth::id() ?? request()->ip());
    }
}
