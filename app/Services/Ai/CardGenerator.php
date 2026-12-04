<?php

namespace App\Services\Ai;

use Illuminate\Http\UploadedFile;

/**
 * Turns uploaded study files into flashcards. Implementations talk to one AI
 * provider (see GeminiCardGenerator); bind another one in AppServiceProvider to swap.
 */
interface CardGenerator
{
    /**
     * Make one set of cards from all the files together.
     *
     * @param  list<UploadedFile>  $files
     * @return list<array{front: string, back: string}>
     *
     * @throws CardGenerationException with a message that is safe to show to the user
     */
    public function generate(array $files, GenerationOptions $options): array;

    /**
     * Whether the provider is configured (e.g. an API key is set).
     */
    public function isAvailable(): bool;
}
