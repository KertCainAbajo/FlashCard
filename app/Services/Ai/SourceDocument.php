<?php

namespace App\Services\Ai;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use ZipArchive;

/**
 * An uploaded study file, checked and prepared for an AI provider:
 *  - PDF and images become inline bytes with their MIME type;
 *  - TXT and DOCX become plain text.
 *
 * The file's real contents are checked (not just its extension), so a renamed
 * file of the wrong type is rejected as unreadable.
 */
final class SourceDocument
{
    /**
     * Allowed upload extensions (also used by the upload form's validation).
     */
    public const EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'txt', 'docx'];

    /**
     * Max upload size per file in kilobytes (10 MB).
     */
    public const MAX_KILOBYTES = 10240;

    /**
     * Most files in one generation.
     */
    public const MAX_FILES = 10;

    /**
     * Photos larger than this (either side, in pixels) or heavier than
     * IMAGE_SHRINK_ABOVE_BYTES are scaled down before sending, so several fit
     * in one request. 2048 px is plenty for the AI to read text in a photo.
     */
    private const IMAGE_MAX_SIDE = 2048;

    private const IMAGE_SHRINK_ABOVE_BYTES = 1_000_000;

    /**
     * Don't try to decode images bigger than this (pixels) in memory.
     */
    private const IMAGE_MAX_DECODE_PIXELS = 40_000_000;

    /**
     * Longest text sent to the model; anything after this is cut off.
     */
    public const MAX_TEXT_CHARACTERS = 500_000;

    /**
     * Largest word/document.xml we are willing to unpack (protects against zip bombs).
     */
    private const MAX_DOCX_XML_BYTES = 50 * 1024 * 1024;

    private const IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    private function __construct(
        public readonly string $mimeType,
        public readonly ?string $bytes = null,
        public readonly ?string $text = null,
        public readonly string $name = '',
    ) {}

    /**
     * @throws CardGenerationException when the file is empty, damaged or not a supported type
     */
    public static function fromUpload(UploadedFile $file): self
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $contents = (string) $file->get();
        $name = self::cleanName($file->getClientOriginalName());

        if ($contents === '' || ! in_array($extension, self::EXTENSIONS, true)) {
            throw CardGenerationException::unreadableFile($name);
        }

        try {
            $document = match ($extension) {
                'pdf' => self::pdf($contents),
                'txt' => self::plainText($contents),
                'docx' => self::docx($contents),
                default => self::image($contents),
            };
        } catch (CardGenerationException) {
            throw CardGenerationException::unreadableFile($name);
        }

        return new self($document->mimeType, $document->bytes, $document->text, $name);
    }

    /**
     * Copy with the text cut to at most $characters (used to share a text budget across files).
     */
    public function withTextLimit(int $characters): self
    {
        if ($this->text === null || mb_strlen($this->text) <= $characters) {
            return $this;
        }

        return new self($this->mimeType, $this->bytes, mb_substr($this->text, 0, max(0, $characters)), $this->name);
    }

    /**
     * Bytes this document adds to the request (inline data is sent base64-encoded).
     */
    public function payloadBytes(): int
    {
        return $this->bytes !== null
            ? (int) (ceil(strlen($this->bytes) / 3) * 4)
            : strlen((string) $this->text);
    }

    /**
     * A file name safe to show to the model: no control characters, no markup, short.
     */
    private static function cleanName(string $name): string
    {
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F<>]+/u', '', $name));

        return mb_substr($name !== '' ? $name : 'file', 0, 100);
    }

    public function isInline(): bool
    {
        return $this->bytes !== null;
    }

    private static function pdf(string $contents): self
    {
        if (! str_starts_with(ltrim(substr($contents, 0, 1024)), '%PDF-')) {
            throw CardGenerationException::unreadableFile();
        }

        return new self('application/pdf', bytes: $contents);
    }

    private static function image(string $contents): self
    {
        $info = @getimagesizefromstring($contents);
        $mime = is_array($info) ? $info['mime'] : null;

        if (! is_array($info) || ! in_array($mime, self::IMAGE_MIME_TYPES, true)) {
            throw CardGenerationException::unreadableFile();
        }

        $shrunk = self::shrinkImage($contents, $info[0], $info[1]);

        return $shrunk !== null
            ? new self('image/jpeg', bytes: $shrunk)
            : new self($mime, bytes: $contents);
    }

    /**
     * Scale a large photo down to IMAGE_MAX_SIDE and re-encode it as JPEG.
     * Returns null (keep the original) when it is already small, GD is missing,
     * there isn't enough memory, or re-encoding a normal-sized image would not help.
     */
    private static function shrinkImage(string $contents, int $width, int $height): ?string
    {
        $tooBig = max($width, $height) > self::IMAGE_MAX_SIDE || strlen($contents) > self::IMAGE_SHRINK_ABOVE_BYTES;

        if (! $tooBig || ! function_exists('imagecreatefromstring') || $width * $height > self::IMAGE_MAX_DECODE_PIXELS) {
            return null;
        }

        // Decoding needs ~5 bytes per pixel (plus a rotated copy and the smaller target).
        // Running out of memory is a fatal error that kills the request, so check first.
        if (! self::ensureMemory($width * $height * 10 + self::IMAGE_MAX_SIDE ** 2 * 5)) {
            return null; // send the original instead
        }

        $source = @imagecreatefromstring($contents);

        if ($source === false) {
            return null;
        }

        $source = self::applyExifOrientation($source, $contents);
        $width = imagesx($source);
        $height = imagesy($source);

        $scale = min(1, self::IMAGE_MAX_SIDE / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $target = imagecreatetruecolor($newWidth, $newHeight);

        if ($target === false) {
            return null;
        }

        // White background, so transparent PNG/WEBP areas don't turn black in JPEG.
        imagefill($target, 0, 0, (int) imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagejpeg($target, null, 85);
        $jpeg = (string) ob_get_clean();

        // Oversized images are always replaced (fewer pixels to send); a heavy but
        // normal-sized one only if the JPEG actually came out smaller.
        return $jpeg !== '' && ($scale < 1 || strlen($jpeg) < strlen($contents)) ? $jpeg : null;
    }

    /**
     * Make sure $bytes more can be allocated, raising PHP's memory_limit (up to 1 GB)
     * if needed. Returns false when that isn't possible.
     */
    private static function ensureMemory(int $bytes): bool
    {
        $limit = self::bytesFromIni((string) ini_get('memory_limit'));

        if ($limit < 0) {
            return true; // unlimited
        }

        $needed = memory_get_usage(true) + $bytes + 16 * 1024 * 1024;

        if ($needed <= $limit) {
            return true;
        }

        return $needed <= 1024 * 1024 * 1024 && ini_set('memory_limit', (string) $needed) !== false;
    }

    private static function bytesFromIni(string $value): int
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
     * Phone photos are often stored sideways with an EXIF "orientation" flag.
     * GD ignores that flag, so rotate the pixels before re-encoding.
     */
    private static function applyExifOrientation(\GdImage $image, string $contents): \GdImage
    {
        if (! function_exists('exif_read_data') || ! str_starts_with($contents, "\xFF\xD8")) {
            return $image;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($contents));
        $angle = match (is_array($exif) ? ($exif['Orientation'] ?? 1) : 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        return $rotated !== false ? $rotated : $image;
    }

    private static function plainText(string $contents): self
    {
        // Strip a UTF-8 byte order mark; convert legacy encodings (e.g. Windows-1252) to UTF-8.
        $contents = (string) preg_replace('/^\xEF\xBB\xBF/', '', $contents);

        if (! mb_check_encoding($contents, 'UTF-8')) {
            $contents = (string) mb_convert_encoding($contents, 'UTF-8', 'Windows-1252');
        }

        return self::fromText($contents);
    }

    private static function docx(string $contents): self
    {
        $path = tempnam(sys_get_temp_dir(), 'docx');

        if ($path === false) {
            throw CardGenerationException::unreadableFile();
        }

        try {
            file_put_contents($path, $contents);

            $zip = new ZipArchive;

            if ($zip->open($path, ZipArchive::RDONLY) !== true) {
                throw CardGenerationException::unreadableFile();
            }

            $stat = $zip->statName('word/document.xml');
            $xml = $stat !== false && $stat['size'] <= self::MAX_DOCX_XML_BYTES
                ? $zip->getFromName('word/document.xml')
                : false;
            $zip->close();
        } finally {
            @unlink($path);
        }

        if (! is_string($xml) || $xml === '') {
            throw CardGenerationException::unreadableFile();
        }

        return self::fromText(self::docxXmlToText($xml));
    }

    /**
     * Pull the visible text out of word/document.xml: one line per paragraph,
     * keeping tabs and line breaks. No external entities or network access.
     */
    private static function docxXmlToText(string $xml): string
    {
        $dom = new DOMDocument;

        if (! @$dom->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT)) {
            throw CardGenerationException::unreadableFile();
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $paragraphs = $xpath->query('//w:body//w:p');
        $lines = [];

        foreach ($paragraphs === false ? [] : $paragraphs as $paragraph) {
            if (! $paragraph instanceof DOMElement) {
                continue;
            }

            $line = '';
            $runs = $xpath->query('.//w:t | .//w:tab | .//w:br | .//w:cr', $paragraph);

            foreach ($runs === false ? [] : $runs as $node) {
                if (! $node instanceof DOMElement) {
                    continue;
                }

                $line .= match ($node->localName) {
                    't' => $node->textContent,
                    'tab' => "\t",
                    default => "\n",
                };
            }

            $lines[] = $line;
        }

        return implode("\n", $lines);
    }

    private static function fromText(string $text): self
    {
        $text = trim((string) preg_replace("/\n{3,}/", "\n\n", str_replace(["\r\n", "\r"], "\n", $text)));

        if ($text === '') {
            throw CardGenerationException::unreadableFile();
        }

        return new self('text/plain', text: mb_substr($text, 0, self::MAX_TEXT_CHARACTERS));
    }
}
