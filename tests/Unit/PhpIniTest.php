<?php

use App\Support\PhpIni;

test('php.ini sizes are read in bytes', function (string $value, int $bytes) {
    expect(PhpIni::parse($value))->toBe($bytes);
})->with([
    ['2M', 2 * 1024 * 1024],
    ['512K', 512 * 1024],
    ['1G', 1024 ** 3],
    ['128m', 128 * 1024 * 1024],
    ['1000', 1000],
    ['-1', -1],
    ['', -1],
]);
