<?php

use App\Http\Controllers\AiUploadPreviewController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\LegalPageController;
use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::get('privacy', [LegalPageController::class, 'privacy'])->name('privacy');
Route::get('terms', [LegalPageController::class, 'terms'])->name('terms');

// Sign-in is "Continue with Google" only. The first sign-in creates the account.
Route::middleware('guest')->group(function () {
    // The welcome page with the "Continue with Google" pop-up already open.
    Route::view('login', 'welcome', ['showLogin' => true])->name('login');

    // Old sign-up links and bookmarks: accounts are now created on the first Google sign-in.
    Route::redirect('register', 'login');

    Route::middleware('throttle:20,1')->group(function () {
        Route::get('auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
        Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
    });
});

Route::post('logout', Logout::class)->middleware('auth')->name('logout');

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

    // Bible verses and quotes in a full-screen, swipe-up feed.
    Route::livewire('inspiration', 'pages::inspiration')->name('inspiration');

    // Deleted decks and cards: restore them or delete them forever.
    Route::livewire('trash', 'pages::trash')->name('trash');

    // Preview of a file picked on the generate form (only the user's own, see UploadPreviews).
    Route::get('ai-uploads/{filename}', AiUploadPreviewController::class)
        ->where('filename', '[A-Za-z0-9._+=-]+') // Livewire temp names: random + base64 of the original name
        ->name('ai-uploads.preview');
});

require __DIR__.'/settings.php';
