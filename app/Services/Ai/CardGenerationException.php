<?php

namespace App\Services\Ai;

use RuntimeException;
use Throwable;

/**
 * A card generation failure. getMessage() is always safe and friendly to show
 * to the user; technical details go to the log, never into this message.
 */
class CardGenerationException extends RuntimeException
{
    public const NOT_CONFIGURED = 'not_configured';

    public const UNREADABLE_FILE = 'unreadable_file';

    public const PROVIDER_BUSY = 'provider_busy';

    public const PROVIDER_OVERLOADED = 'provider_overloaded';

    public const PROVIDER_ERROR = 'provider_error';

    public const BAD_RESPONSE = 'bad_response';

    public const NO_CARDS = 'no_cards';

    public function __construct(public readonly string $reason, string $message, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    public static function notConfigured(): self
    {
        return new self(self::NOT_CONFIGURED, __('AI card generation is not set up on this server yet.'));
    }

    public static function unreadableFile(): self
    {
        return new self(self::UNREADABLE_FILE, __('We could not read that file. Please upload a PDF, image, TXT or DOCX file that is not empty or damaged.'));
    }

    /**
     * HTTP 429: the free API quota (requests per minute / per day) is used up.
     */
    public static function providerBusy(?Throwable $previous = null): self
    {
        return new self(self::PROVIDER_BUSY, __('The AI service\'s free quota is used up for now. Please try again in a few minutes.'), $previous);
    }

    /**
     * HTTP 503 (after retries and the fallback model): Google's servers are overloaded.
     * Temporary and not the user's fault, so it does not count toward their daily limit.
     */
    public static function providerOverloaded(?Throwable $previous = null): self
    {
        return new self(self::PROVIDER_OVERLOADED, __('Google\'s AI is overloaded right now, which happens at busy times. This try did not count toward your daily limit. Please try again in a minute.'), $previous);
    }

    public static function providerError(?Throwable $previous = null): self
    {
        return new self(self::PROVIDER_ERROR, __('The AI service could not process this file right now. Please try again later.'), $previous);
    }

    public static function badResponse(): self
    {
        return new self(self::BAD_RESPONSE, __('The AI returned something we could not understand. Please try again.'));
    }

    public static function noCards(): self
    {
        return new self(self::NO_CARDS, __('No flashcards could be made from this file. Try a clearer photo or a file with more text.'));
    }
}
