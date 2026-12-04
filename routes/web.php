<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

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
});

require __DIR__.'/settings.php';
