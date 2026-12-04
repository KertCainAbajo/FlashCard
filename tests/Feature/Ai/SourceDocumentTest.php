<?php

use App\Services\Ai\CardGenerationException;
use App\Services\Ai\SourceDocument;
use Illuminate\Http\UploadedFile;

/**
 * Build a minimal .docx (a zip with word/document.xml) for testing.
 */
function makeDocx(string $bodyXml): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'test-docx');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
    $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
        .$bodyXml
        .'</w:body></w:document>');
    $zip->close();

    $contents = (string) file_get_contents($path);
    unlink($path);

    return UploadedFile::fake()->createWithContent('notes.docx', $contents);
}

test('text is extracted from a DOCX, one line per paragraph', function () {
    $doc = SourceDocument::fromUpload(makeDocx(
        '<w:p><w:r><w:t>Cells are the basic unit</w:t></w:r><w:r><w:t xml:space="preserve"> of life.</w:t></w:r></w:p>'
        .'<w:p><w:r><w:t>Mitochondria</w:t><w:tab/><w:t>make ATP.</w:t></w:r></w:p>'
        .'<w:p><w:r><w:t>Línea con acentos: ñ, é.</w:t></w:r></w:p>'
    ));

    expect($doc->isInline())->toBeFalse()
        ->and($doc->text)->toBe("Cells are the basic unit of life.\nMitochondria\tmake ATP.\nLínea con acentos: ñ, é.");
});

test('a DOCX with no text is unreadable', function () {
    SourceDocument::fromUpload(makeDocx('<w:p></w:p>'));
})->throws(CardGenerationException::class);

test('a file named .docx that is not a zip is unreadable', function () {
    SourceDocument::fromUpload(UploadedFile::fake()->createWithContent('notes.docx', 'plain text, not a zip'));
})->throws(CardGenerationException::class);

test('DOCX XML with an external entity is not expanded', function () {
    $doc = SourceDocument::fromUpload(makeDocx('<w:p><w:r><w:t>Safe text</w:t></w:r></w:p>'));

    expect($doc->text)->toBe('Safe text');

    // A document that declares an external entity must not read local files.
    $path = tempnam(sys_get_temp_dir(), 'test-docx');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('word/document.xml', '<?xml version="1.0"?><!DOCTYPE d [<!ENTITY x SYSTEM "file:///etc/passwd">]>'
        .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Hi &x;</w:t></w:r></w:p></w:body></w:document>');
    $zip->close();
    $contents = (string) file_get_contents($path);
    unlink($path);

    $doc = SourceDocument::fromUpload(UploadedFile::fake()->createWithContent('evil.docx', $contents));

    expect($doc->text)->toBe('Hi');
});

test('TXT is read as text; a byte order mark and Windows line endings are cleaned up', function () {
    $doc = SourceDocument::fromUpload(UploadedFile::fake()->createWithContent('a.txt', "\xEF\xBB\xBFLine one\r\nLine two\r\n"));

    expect($doc->text)->toBe("Line one\nLine two");
});

test('TXT in a legacy encoding is converted to UTF-8', function () {
    $doc = SourceDocument::fromUpload(UploadedFile::fake()->createWithContent('a.txt', "caf\xE9")); // "café" in Windows-1252

    expect($doc->text)->toBe('café');
});

test('an empty or whitespace-only TXT is unreadable', function () {
    SourceDocument::fromUpload(UploadedFile::fake()->createWithContent('a.txt', "  \n\n  "));
})->throws(CardGenerationException::class);

test('very long text is cut to the maximum length', function () {
    $doc = SourceDocument::fromUpload(UploadedFile::fake()->createWithContent('a.txt', str_repeat('a', SourceDocument::MAX_TEXT_CHARACTERS + 100)));

    expect(mb_strlen((string) $doc->text))->toBe(SourceDocument::MAX_TEXT_CHARACTERS);
});

test('images are detected by their contents', function () {
    $doc = SourceDocument::fromUpload(UploadedFile::fake()->image('photo.jpg', 20, 20));

    expect($doc->isInline())->toBeTrue()
        ->and($doc->mimeType)->toBe('image/jpeg');
});

test('a fake image is unreadable', function () {
    SourceDocument::fromUpload(UploadedFile::fake()->createWithContent('photo.png', 'not really a png'));
})->throws(CardGenerationException::class);
