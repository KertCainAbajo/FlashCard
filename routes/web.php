<?php

use App\Http\Controllers\AiUploadPreviewController;
use App\Http\Controllers\LegalPageController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::get('privacy', [LegalPageController::class, 'privacy'])->name('privacy');
Route::get('terms', [LegalPageController::class, 'terms'])->name('terms');

Route::middleware(['auth', 'verified'])->group(function () {
    // The dashboard is the deck list.
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');

    Route::livewire('decks/create', 'pages::decks.create')
        ->middleware('can:create,App\Models\Deck')
        ->name('decks.create');

    Route::livewire('decks/{deck}', 'pages::decks.show')
        ->middleware('can:view,deck')
        ->name('decks.show');

    Route::livewire('decks/{deck}/edit', 'pages::decks.edit')
        ->middleware('can:update,deck')
        ->name('decks.edit');

    Route::livewire('decks/{deck}/study', 'pages::decks.study')
        ->middleware('can:view,deck')
        ->name('decks.study');

    Route::livewire('decks/{deck}/generate', 'pages::decks.generate')
        ->middleware('can:update,deck')
        ->name('decks.generate');

    // Deleted decks and cards: restore them or delete them forever.
    Route::livewire('trash', 'pages::trash')->name('trash');

    // Preview of a file picked on the generate form (only the user's own, see UploadPreviews).
    Route::get('ai-uploads/{filename}', AiUploadPreviewController::class)
        ->where('filename', '[A-Za-z0-9._+=-]+') // Livewire temp names: random + base64 of the original name
        ->name('ai-uploads.preview');
});

require __DIR__.'/settings.php';
