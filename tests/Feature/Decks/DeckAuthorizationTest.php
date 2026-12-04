<?php

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->deck = Deck::factory()->for($this->owner)->create(['title' => 'Private deck']);
    $this->card = Card::factory()->for($this->deck)->create(['front' => 'Secret front']);

    $this->intruder = User::factory()->create();
    $this->actingAs($this->intruder);
});

test('a user cannot open another user\'s deck pages', function (string $route) {
    $this->get(route($route, $this->deck))->assertForbidden();
})->with(['decks.show', 'decks.edit', 'decks.study']);

test('a user cannot mount another user\'s deck components', function (string $component) {
    Livewire::test($component, ['deck' => $this->deck])->assertForbidden();
})->with(['pages::decks.show', 'pages::decks.edit', 'pages::decks.study']);

test('a user does not see another user\'s deck on the dashboard', function () {
    $this->get(route('dashboard'))->assertOk()->assertDontSee('Private deck');
});

test('a user cannot delete another user\'s deck', function () {
    Livewire::test('pages::dashboard')
        ->call('confirmDelete', $this->deck->id)
        ->assertNotFound();

    expect($this->deck->fresh())->not->toBeNull();
});

test('the owner can open all of their deck pages', function (string $route) {
    $this->actingAs($this->owner)
        ->get(route($route, $this->deck))
        ->assertOk();
})->with(['decks.show', 'decks.edit', 'decks.study']);

test('the deck policy only allows the owner', function () {
    expect($this->owner->can('view', $this->deck))->toBeTrue()
        ->and($this->owner->can('update', $this->deck))->toBeTrue()
        ->and($this->owner->can('delete', $this->deck))->toBeTrue()
        ->and($this->intruder->can('view', $this->deck))->toBeFalse()
        ->and($this->intruder->can('update', $this->deck))->toBeFalse()
        ->and($this->intruder->can('delete', $this->deck))->toBeFalse();
});
