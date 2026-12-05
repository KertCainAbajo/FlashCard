<?php

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('every app page has the styled confirm pop-up', function () {
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-test="confirm-dialog"', escape: false)
        ->assertSee('x-on:confirm-action.window', escape: false);
});

test('no page uses the browser\'s plain confirm box any more', function () {
    $deck = Deck::factory()->for($this->user)->create();
    Card::factory()->for($deck)->create();
    $trashed = Deck::factory()->for($this->user)->create();
    $trashed->delete();

    foreach ([route('decks.show', $deck), route('trash'), route('decks.generate', $deck)] as $url) {
        $this->get($url)->assertOk()->assertDontSee('wire:confirm', escape: false);
    }

    $this->get(route('decks.show', $deck))
        ->assertSee("\$dispatch('confirm-action'", escape: false)
        ->assertSee('Move this card to the trash?');

    $this->get(route('trash'))
        ->assertSee('Delete this reviewer permanently?');
});

test('confirm pop-ups share the alert panel look', function () {
    Deck::factory()->for($this->user)->create();

    $this->get(route('dashboard'))
        ->assertSee('class="alert-dialog"', escape: false)
        ->assertSee('Move this reviewer to the trash?');
});
