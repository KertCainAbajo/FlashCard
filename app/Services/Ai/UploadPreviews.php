<?php

namespace App\Services\Ai;

use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Remembers, in the user's session, which temporary uploads they may preview.
 *
 * Livewire's temporary files are not tied to a user, so the preview route only
 * serves files that were added to this session's generate form, and only until
 * they are removed or used.
 */
final class UploadPreviews
{
    private const SESSION_KEY = 'ai_upload_previews';

    /**
     * MIME types the preview route sends, by extension. Never taken from the
     * file's contents, so a renamed file can't be served as something else.
     */
    public const INLINE_TYPES = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    public static function allow(TemporaryUploadedFile $file): void
    {
        session()->put(self::SESSION_KEY, array_values(array_unique([...self::allowed(), $file->getFilename()])));
    }

    public static function revoke(TemporaryUploadedFile $file): void
    {
        session()->put(self::SESSION_KEY, array_values(array_diff(self::allowed(), [$file->getFilename()])));
    }

    public static function allows(string $filename): bool
    {
        return in_array($filename, self::allowed(), true);
    }

    /**
     * How the file can be shown: "image", "pdf" (both via the preview route) or "text".
     */
    public static function kind(TemporaryUploadedFile $file): string
    {
        return match (strtolower($file->getClientOriginalExtension())) {
            'pdf' => 'pdf',
            'jpg', 'jpeg', 'png', 'webp' => 'image',
            default => 'text',
        };
    }

    /**
     * @return list<string>
     */
    private static function allowed(): array
    {
        $value = session(self::SESSION_KEY, []);

        return is_array($value) ? array_values(array_filter($value, is_string(...))) : [];
    }
}
