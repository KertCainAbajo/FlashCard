<?php

namespace App\Http\Controllers;

use App\Services\Ai\UploadPreviews;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows a file the user picked on the "Generate with AI" form (an image or PDF),
 * inline in the page, so they can check it before generating.
 */
class AiUploadPreviewController extends Controller
{
    public function __invoke(string $filename): Response
    {
        // Only files added to this user's form in this session, and only while they exist.
        abort_unless(UploadPreviews::allows($filename), 404);

        $file = TemporaryUploadedFile::createFromLivewire($filename);
        $type = UploadPreviews::INLINE_TYPES[strtolower($file->getClientOriginalExtension())] ?? null;

        abort_if($type === null || ! $file->exists(), 404);

        $headers = [
            'Content-Type' => $type,
            'Content-Disposition' => 'inline; filename="preview.'.strtolower($file->getClientOriginalExtension()).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ];

        // Images can't run scripts anyway; sandbox them as extra protection.
        // (Not for PDFs: browsers refuse to show PDFs in a sandbox.)
        if (str_starts_with($type, 'image/')) {
            $headers['Content-Security-Policy'] = "sandbox; default-src 'none'; img-src 'self'";
        }

        return response((string) $file->get(), 200, $headers);
    }
}
