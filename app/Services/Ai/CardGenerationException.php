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

    public const TIMED_OUT = 'timed_out';

    public const TOO_LARGE = 'too_large';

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

    public static function unreadableFile(?string $fileName = null): self
    {
        return new self(self::UNREADABLE_FILE, $fileName === null
            ? __('We could not read that file. Please upload a PDF, image, TXT or DOCX file that is not empty or damaged.')
            : __('We could not read ":name". Remove it, or upload a PDF, image, TXT or DOCX file that is not empty or damaged.', ['name' => $fileName]));
    }

    /**
     * The files together are more than one AI request can carry.
     */
    public static function tooLarge(int $maxMegabytes): self
    {
        return new self(self::TOO_LARGE, __('These files are too big to send together (about :max MB at most; photos are shrunk automatically, PDFs are not). Remove a file or two and try again.', ['max' => $maxMegabytes]));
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
        return new self(self::PROVIDER_OVERLOADED, __('Google\'s AI is overloaded right now, which happens at busy times. Please try again in a minute.'), $previous);
    }

    public static function providerError(?Throwable $previous = null): self
    {
        return new self(self::PROVIDER_ERROR, __('The AI service could not process this file right now. Please try again later.'), $previous);
    }

    /**
     * The AI did not finish within the time budget (usually a very large card count).
     */
    public static function timedOut(?Throwable $previous = null): self
    {
        return new self(self::TIMED_OUT, __('The AI took too long to finish. Try asking for fewer cards, or leave the number empty, or upload a shorter file.'), $previous);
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
