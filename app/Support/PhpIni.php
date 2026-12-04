<?php

namespace App\Support;

/**
 * Reads size settings from php.ini ("2M", "512K", "1G", "-1").
 */
final class PhpIni
{
    /**
     * The setting in bytes, or -1 when it is unlimited / not set.
     */
    public static function bytes(string $key): int
    {
        return self::parse((string) ini_get($key));
    }

    public static function parse(string $value): int
    {
        $value = trim($value);

        if ($value === '' || $value === '-1') {
            return -1;
        }

        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }

    /**
     * Largest file PHP accepts in one upload, in bytes (-1 = no limit).
     * Both the per-file and the whole-request limit apply; 0 means unlimited for post_max_size.
     */
    public static function maxUploadBytes(): int
    {
        $limits = array_filter(
            [self::bytes('upload_max_filesize'), self::bytes('post_max_size')],
            fn (int $bytes): bool => $bytes > 0,
        );

        return $limits === [] ? -1 : min($limits);
    }
}
