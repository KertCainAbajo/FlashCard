<?php

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->deck = Deck::factory()->for($this->user)->create(['title' => 'Capitals']);
    $this->actingAs($this->user);
});

test('the deck page shows its cards', function () {
    Card::factory()->for($this->deck)->create(['front' => 'Japan', 'back' => 'Tokyo']);

    $this->get(route('decks.show', $this->deck))
        ->assertOk()
        ->assertSee('Capitals')
        ->assertSee('Japan')
        ->assertSee('Tokyo')
        ->assertSee('1 card');
});

test('the deck page has an empty state', function () {
    $this->get(route('decks.show', $this->deck))
        ->assertOk()
        ->assertSee('This reviewer has no cards yet');
});

test('a card can be added', function () {
    Livewire::test('pages::decks.show', ['deck' => $this->deck])
        ->set('newCard.front', 'Japan')
        ->set('newCard.back', 'Tokyo')
        ->call('addCard')
        ->assertHasNoErrors()
        ->assertSet('newCard.front', '')
        ->assertSet('newCard.back', '')
        ->assertSee('Japan');

    $card = Card::sole();
    expect($card->deck_id)->toBe($this->deck->id)
        ->and($card->front)->toBe('Japan')
        ->and($card->back)->toBe('Tokyo')
        ->and($card->due_at)->toBeNull()
        ->and($card->ease_factor)->toBe(2.5)
        ->and($card->interval)->toBe(0)
        ->and($card->repetitions)->toBe(0);
});

test('adding a card validates both sides', function (array $data, array $errors) {
    Livewire::test('pages::decks.show', ['deck' => $this->deck])
        ->set($data)
        ->call('addCard')
        ->assertHasErrors($errors);

    expect(Card::count())->toBe(0);
})->with([
    'front missing' => [['newCard.front' => '', 'newCard.back' => 'Tokyo'], ['newCard.front' => 'required']],
    'back missing' => [['newCard.front' => 'Japan', 'newCard.back' => ''], ['newCard.back' => 'required']],
    'front too long' => [['newCard.front' => str_repeat('a', 2001), 'newCard.back' => 'Tokyo'], ['newCard.front' => 'max']],
]);

test('card validation messages use friendly field names', function () {
    Livewire::test('pages::decks.show', ['deck' => $this->deck])
        ->call('addCard')
        ->assertSee('The front field is required.')
        ->assertSee('The back field is required.');
});

test('a card can be edited inline', function () {
    $card = Card::factory()->for($this->deck)->create(['front' => 'Japan', 'back' => 'Kyoto']);

    Livewire::test('pages::decks.show', ['deck' => $this->deck])
        ->call('startEditing', $card->id)
        ->assertSet('editingCardId', $card->id)
        ->assertSet('editCard.back', 'Kyoto')
        ->set('editCard.back', 'Tokyo')
        ->call('updateCard')
        ->assertHasNoErrors()
        ->assertSet('editingCardId', null);

    expect($card->fresh()->back)->toBe('Tokyo');
});

test('editing a card validates both sides', function () {
    $card = Card::factory()->for($this->deck)->create(['front' => 'Japan', 'back' => 'Tokyo']);

    Livewire::test('pages::decks.show', ['deck' => $this->deck])
        ->call('startEditing', $card->id)
        ->set('editCard.front', '')
        ->call('updateCard')
        ->assertHasErrors(['editCard.front' => 'required']);

    expect($card->fresh()->front)->toBe('Japan');
});

test('editing can be cancelled', function () {
    $card = Card::factory()->for($this->deck)->create(['front' => 'Japan']);

    Livewire::test('pages::decks.show', ['deck' => $this->deck])
        ->call('startEditing', $card->id)
        ->set('editCard.front', 'Changed')
        ->call('cancelEditing')
        ->assertSet('editingCardId', null);

    expect($card->fresh()->front)->toBe('Japan');
});

test('deleting a card moves it to the trash', function () {
    $card = Card::factory()->for($this->deck)->create();
    $other = Card::factory()->for($this->deck)->create();

    Livewire::test('pages::decks.show', ['deck' => $this->deck])
        ->call('deleteCard', $card->id)
        ->assertHasNoErrors();

    $this->assertSoftDeleted($card);
    expect(Card::pluck('id')->all())->toBe([$other->id]);
});

test('cards from another deck cannot be edited or deleted through this deck', function () {
    $foreignCard = Card::factory()->create(['front' => 'Not yours']);

    Livewire::test('pages::decks.show', ['deck' => $this->deck])
        ->call('startEditing', $foreignCard->id)
        ->assertNotFound();

    Livewire::test('pages::decks.show', ['deck' => $this->deck])
        ->call('deleteCard', $foreignCard->id)
        ->assertNotFound();

    expect($foreignCard->fresh())->not->toBeNull()
        ->front->toBe('Not yours');
});
