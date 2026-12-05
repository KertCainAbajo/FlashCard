<?php

use App\Models\Deck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a missing page shows the branded 404 page with a way home', function () {
    $this->get('/no-such-page')
        ->assertNotFound()
        ->assertSee('data-test="error-page"', escape: false)
        ->assertSee('Page not found')
        ->assertSee('Go to the home page');
});

test('a missing reviewer sends a signed-in user back to My Reviewers', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('decks.show', 999999))
        ->assertNotFound()
        ->assertSee('Page not found')
        ->assertSee('Go to My Reviewers');
});

test('opening someone else\'s reviewer shows the branded 403 page', function () {
    $deck = Deck::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('decks.show', $deck))
        ->assertForbidden()
        ->assertSee('This is not yours to open')
        ->assertDontSee($deck->title);
});

test('server errors use the bare page that needs no database or assets', function () {
    $html = view('errors.500')->render();

    expect($html)
        ->toContain('Something went wrong')
        ->toContain('data-test="error-page"')
        ->not->toContain('/build/');
});
