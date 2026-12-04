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
     * Max upload size in kilobytes (10 MB).
     */
    public const MAX_KILOBYTES = 10240;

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
    ) {}

    /**
     * @throws CardGenerationException when the file is empty, damaged or not a supported type
     */
    public static function fromUpload(UploadedFile $file): self
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $contents = (string) $file->get();

        if ($contents === '' || ! in_array($extension, self::EXTENSIONS, true)) {
            throw CardGenerationException::unreadableFile();
        }

        return match ($extension) {
            'pdf' => self::pdf($contents),
            'txt' => self::plainText($contents),
            'docx' => self::docx($contents),
            default => self::image($contents),
        };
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

        if (! in_array($mime, self::IMAGE_MIME_TYPES, true)) {
            throw CardGenerationException::unreadableFile();
        }

        return new self($mime, bytes: $contents);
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
